package com.robot.imu

import android.app.Activity
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.hardware.Sensor
import android.hardware.SensorEvent
import android.hardware.SensorEventListener
import android.hardware.SensorManager
import android.hardware.usb.UsbConstants
import android.hardware.usb.UsbDeviceConnection
import android.hardware.usb.UsbEndpoint
import android.hardware.usb.UsbManager
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.HandlerThread
import android.os.Looper
import android.os.Process
import android.view.WindowManager
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.TextView
import java.nio.ByteBuffer
import java.nio.ByteOrder
import kotlin.math.atan2

/**
 * Streams gyro + accelerometer to the ESP32-S3 over USB (CDC-ACM).
 * Packet (31 bytes, little endian):
 *   AA 55 | u32 timestamp_us | f32 ax ay az (m/s2) | f32 gx gy gz (rad/s) | u8 xor(bytes 2..29)
 * Commands are sent as text: "#b\n", "#p60\n", ...
 */
class MainActivity : Activity(), SensorEventListener {

    private val actionUsb = "com.robot.imu.USB_PERMISSION"

    private lateinit var usb: UsbManager
    private lateinit var sm: SensorManager
    private lateinit var sensorThread: HandlerThread
    private lateinit var status: TextView

    private val lock = Any()
    private var conn: UsbDeviceConnection? = null
    private var epOut: UsbEndpoint? = null

    private val acc = FloatArray(3)
    private val pkt = ByteBuffer.allocate(31).order(ByteOrder.LITTLE_ENDIAN)

    @Volatile private var count = 0
    @Volatile private var errors = 0
    @Volatile private var angle = 0f

    private val usbReceiver = object : BroadcastReceiver() {
        override fun onReceive(c: Context, i: Intent) {
            when (i.action) {
                actionUsb ->
                    if (i.getBooleanExtra(UsbManager.EXTRA_PERMISSION_GRANTED, false)) findAndOpen()
                UsbManager.ACTION_USB_DEVICE_DETACHED -> close()
            }
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        usb = getSystemService(USB_SERVICE) as UsbManager
        sm = getSystemService(SENSOR_SERVICE) as SensorManager
        buildUi()

        val filter = IntentFilter().apply {
            addAction(actionUsb)
            addAction(UsbManager.ACTION_USB_DEVICE_DETACHED)
        }
        if (Build.VERSION.SDK_INT >= 33) registerReceiver(usbReceiver, filter, RECEIVER_NOT_EXPORTED)
        else registerReceiver(usbReceiver, filter)

        // Sensors on a high-priority thread, fastest rate, no batching
        sensorThread = HandlerThread("imu", Process.THREAD_PRIORITY_URGENT_DISPLAY).apply { start() }
        val h = Handler(sensorThread.looper)
        sm.getDefaultSensor(Sensor.TYPE_ACCELEROMETER)?.let { sm.registerListener(this, it, 0, 0, h) }
        sm.getDefaultSensor(Sensor.TYPE_GYROSCOPE)?.let { sm.registerListener(this, it, 0, 0, h) }

        findAndOpen()

        val ui = Handler(Looper.getMainLooper())
        ui.post(object : Runnable {
            var last = 0
            override fun run() {
                val n = count
                val hz = (n - last) * 2
                last = n
                status.text = "USB: ${if (epOut != null) "connected" else "NOT connected"}\n" +
                        "Rate: $hz Hz\n" +
                        "Angle: ${"%.1f".format(angle)}°\n" +
                        "USB errors: $errors"
                ui.postDelayed(this, 500)
            }
        })
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        findAndOpen()
    }

    override fun onDestroy() {
        sm.unregisterListener(this)
        unregisterReceiver(usbReceiver)
        close()
        sensorThread.quitSafely()
        super.onDestroy()
    }

    // ---------------- USB ----------------
    private fun findAndOpen() {
        if (epOut != null) return
        val dev = usb.deviceList.values.firstOrNull() ?: return
        if (!usb.hasPermission(dev)) {
            val pi = PendingIntent.getBroadcast(
                this, 0, Intent(actionUsb).setPackage(packageName), PendingIntent.FLAG_MUTABLE
            )
            usb.requestPermission(dev, pi)
            return
        }
        val c = usb.openDevice(dev) ?: return
        var out: UsbEndpoint? = null
        var commId = 0
        for (i in 0 until dev.interfaceCount) {
            val itf = dev.getInterface(i)
            if (itf.interfaceClass == UsbConstants.USB_CLASS_COMM) commId = itf.id
            if (itf.interfaceClass == UsbConstants.USB_CLASS_CDC_DATA && out == null) {
                for (e in 0 until itf.endpointCount) {
                    val ep = itf.getEndpoint(e)
                    if (ep.type == UsbConstants.USB_ENDPOINT_XFER_BULK &&
                        ep.direction == UsbConstants.USB_DIR_OUT
                    ) {
                        c.claimInterface(itf, true)
                        out = ep
                    }
                }
            }
        }
        if (out == null) { c.close(); return }
        // SET_CONTROL_LINE_STATE: DTR only (RTS can reset the ESP32-S3)
        c.controlTransfer(0x21, 0x22, 0x01, commId, null, 0, 100)
        synchronized(lock) { conn = c; epOut = out }
    }

    private fun close() {
        synchronized(lock) { conn?.close(); conn = null; epOut = null }
    }

    private fun send(data: ByteArray, len: Int) {
        synchronized(lock) {
            val c = conn ?: return
            val ep = epOut ?: return
            if (c.bulkTransfer(ep, data, len, 5) < 0) errors++
        }
    }

    private fun sendCmd(cmd: String) {
        if (cmd.isEmpty()) return
        val b = "#$cmd\n".toByteArray()
        send(b, b.size)
    }

    // ---------------- Sensors ----------------
    override fun onSensorChanged(e: SensorEvent) {
        when (e.sensor.type) {
            Sensor.TYPE_ACCELEROMETER -> {
                System.arraycopy(e.values, 0, acc, 0, 3)
                return
            }
            Sensor.TYPE_GYROSCOPE -> Unit
            else -> return
        }
        // one packet per gyro sample, with the latest accelerometer values
        angle = Math.toDegrees(atan2(acc[2], acc[1]).toDouble()).toFloat()
        pkt.clear()
        pkt.put(0xAA.toByte())
        pkt.put(0x55.toByte())
        pkt.putInt((e.timestamp / 1000L).toInt())
        pkt.putFloat(acc[0]); pkt.putFloat(acc[1]); pkt.putFloat(acc[2])
        pkt.putFloat(e.values[0]); pkt.putFloat(e.values[1]); pkt.putFloat(e.values[2])
        val a = pkt.array()
        var x = 0
        for (i in 2 until 30) x = x xor a[i].toInt()
        pkt.put(x.toByte())
        send(a, 31)
        count++
    }

    override fun onAccuracyChanged(sensor: Sensor?, accuracy: Int) {}

    // ---------------- UI ----------------
    private fun buildUi() {
        val root = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(40, 80, 40, 40)
        }
        status = TextView(this).apply { textSize = 22f }
        root.addView(status)

        val row = LinearLayout(this).apply { orientation = LinearLayout.HORIZONTAL }
        listOf("Balance" to "b", "Stop" to "x", "Stand up" to "u", "Wander" to "w").forEach { (label, cmd) ->
            row.addView(
                Button(this).apply { text = label; setOnClickListener { sendCmd(cmd) } },
                LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f)
            )
        }
        root.addView(row)

        val input = EditText(this).apply { hint = "tuning: p60  d1.5  s5  o-2" }
        root.addView(input)
        root.addView(Button(this).apply {
            text = "Send"
            setOnClickListener { sendCmd(input.text.toString().trim()) }
        })
        setContentView(root)
    }
}
