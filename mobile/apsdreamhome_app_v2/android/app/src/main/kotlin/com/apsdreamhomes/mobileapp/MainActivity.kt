package com.apsdreamhomes.mobileapp

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.provider.OpenableColumns
import android.view.WindowManager
import androidx.activity.ComponentActivity
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import io.flutter.embedding.android.FlutterFragmentActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File

/**
 * MainActivity - Flutter host with deep-link plumbing.
 *
 * The APS Dream Home ecosystem shares links such as:
 *   apsdreamhome://property/123
 *   apsdreamhome://colony/3
 *   apsdreamhome://offers?promo=FESTIVE21
 *
 * The launch intent (cold start) and every onNewIntent (warm tap) are handed
 * to Dart over the method channel "apsdreamhome/deeplinks":
 *   getInitialLink -> String?  (Dart pulls once on startup)
 *   onLink         -> event    (Dart handler fires on warm taps)
 */
class MainActivity: FlutterFragmentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        // S453: opt into edge-to-edge insets. The launch theme is no longer
        // fullscreen, so the app no longer claims the entire display on launch.
        // FlutterFragmentActivity (not FlutterActivity) is required: it extends
        // ComponentActivity, which enableEdgeToEdge() needs — casting a plain
        // FlutterActivity crashes on launch (ClassCastException, found in E2E).
        (this as ComponentActivity).enableEdgeToEdge()
        super.onCreate(savedInstanceState)
    }

    private val channelName = "apsdreamhome/deeplinks"
    private val widgetChannelName = "apsdreamhome/home_widget"
    private val documentsChannelName = "apsdreamhome/documents"
    private val secureScreenChannelName = "apsdreamhome/secure_screen"

    private var channel: MethodChannel? = null
    private var pendingLink: String? = null
    private var pendingDocumentResult: MethodChannel.Result? = null

    /**
     * System document picker (Storage Access Framework). Returns a cached
     * file path to Dart - no storage permission is needed because the user
     * explicitly grants access to the picked document.
     */
    private val pickDocumentLauncher =
        registerForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
            val result = pendingDocumentResult
            pendingDocumentResult = null
            if (result == null) return@registerForActivityResult
            if (uri == null) {
                result.success(null) // user cancelled
                return@registerForActivityResult
            }
            try {
                val input = contentResolver.openInputStream(uri)
                    ?: throw IllegalStateException("Cannot open the selected file")
                val displayName =
                    queryDisplayName(uri) ?: "document_${System.currentTimeMillis()}"
                val safeName = displayName.replace(Regex("[^A-Za-z0-9._-]"), "_")
                val outFile =
                    File(cacheDir, "picked_${System.currentTimeMillis()}_$safeName")
                input.use { ins -> outFile.outputStream().use { outs -> ins.copyTo(outs) } }
                result.success(outFile.absolutePath)
            } catch (e: Exception) {
                result.error("PICK_FAILED", e.message, null)
            }
        }

    private fun queryDisplayName(uri: Uri): String? {
        contentResolver
            .query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)
            ?.use { cursor ->
                if (cursor.moveToFirst()) {
                    val index = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
                    if (index >= 0) return cursor.getString(index)
                }
            }
        return null
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        pendingLink = intent?.dataString

        val ch = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, channelName)
        ch.setMethodCallHandler { call, result ->
            when (call.method) {
                "getInitialLink" -> {
                    result.success(pendingLink)
                    pendingLink = null
                }
                else -> result.notImplemented()
            }
        }
        channel = ch
        // Cold start: Dart pulls the launch link via getInitialLink.
        // Warm taps: onNewIntent below pushes onLink events.

        // Home-screen "Next EMI" widget bridge: the app pushes the values,
        // the widget only renders what was stored (never computes them).
        val widgetChannel =
            MethodChannel(flutterEngine.dartExecutor.binaryMessenger, widgetChannelName)
        widgetChannel.setMethodCallHandler { call, result ->
            when (call.method) {
                "updateNextEmi" -> {
                    val prefs = getSharedPreferences(
                        NextEmiWidgetProvider.PREFS,
                        Context.MODE_PRIVATE,
                    ).edit()
                    prefs.putString(NextEmiWidgetProvider.KEY_TITLE, call.argument<String>("title"))
                    prefs.putString(NextEmiWidgetProvider.KEY_DATE, call.argument<String>("date"))
                    prefs.putString(NextEmiWidgetProvider.KEY_AMOUNT, call.argument<String>("amount"))
                    prefs.apply()
                    NextEmiWidgetProvider.updateAll(this)
                    result.success(true)
                }
                else -> result.notImplemented()
            }
        }

        // Document picker bridge (PDF/DOC/images) for the customer
        // documents page - see pickDocumentLauncher above.
        val documentsChannel =
            MethodChannel(flutterEngine.dartExecutor.binaryMessenger, documentsChannelName)
        documentsChannel.setMethodCallHandler { call, result ->
            when (call.method) {
                "pickDocument" -> {
                    if (pendingDocumentResult != null) {
                        result.error("BUSY", "A file picker is already open", null)
                    } else {
                        pendingDocumentResult = result
                        pickDocumentLauncher.launch(
                            arrayOf(
                                "application/pdf",
                                "application/msword",
                                "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
                                "image/*",
                            ),
                        )
                    }
                }
                else -> result.notImplemented()
            }
        }

        // Screenshot / screen-recording protection for sensitive screens
        // (payments, documents, KYC, the app lock). FLAG_SECURE also hides
        // these screens from the recent-apps thumbnail.
        val secureChannel =
            MethodChannel(flutterEngine.dartExecutor.binaryMessenger, secureScreenChannelName)
        secureChannel.setMethodCallHandler { call, result ->
            when (call.method) {
                "setSecure" -> {
                    val secure = call.argument<Boolean>("secure") ?: false
                    if (secure) {
                        window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
                    } else {
                        window.clearFlags(WindowManager.LayoutParams.FLAG_SECURE)
                    }
                    result.success(true)
                }
                else -> result.notImplemented()
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        val link = intent.dataString ?: return
        pendingLink = link
        val ch = channel
        if (ch != null) {
            android.os.Handler(mainLooper).post {
                ch.invokeMethod("onLink", link)
            }
        }
    }
}
