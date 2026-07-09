package com.minibudget.plugins.applock

import android.content.Context
import android.os.Build
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject

object AppLockFunctions {
    private fun authenticators(): Int {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            BiometricManager.Authenticators.BIOMETRIC_STRONG or
                BiometricManager.Authenticators.DEVICE_CREDENTIAL
        } else {
            BiometricManager.Authenticators.BIOMETRIC_STRONG
        }
    }

    class IsAvailable(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val result = BiometricManager.from(context).canAuthenticate(authenticators())

            return BridgeResponse.success(
                mapOf("available" to (result == BiometricManager.BIOMETRIC_SUCCESS)),
            )
        }
    }

    class Authenticate(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String
                ?: "MiniBudget\\AppLock\\Events\\AuthenticationCompleted"

            activity.runOnUiThread {
                val callback = object : BiometricPrompt.AuthenticationCallback() {
                    override fun onAuthenticationSucceeded(
                        result: BiometricPrompt.AuthenticationResult,
                    ) {
                        dispatch(event, id, true)
                    }

                    override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                        dispatch(event, id, false)
                    }
                }

                val prompt = BiometricPrompt(
                    activity,
                    ContextCompat.getMainExecutor(activity),
                    callback,
                )
                val info = BiometricPrompt.PromptInfo.Builder()
                    .setTitle("Unlock Mini Budget")
                    .setSubtitle("Confirm your identity to view your budget")
                    .setAllowedAuthenticators(authenticators())
                    .build()

                prompt.authenticate(info)
            }

            return BridgeResponse.success(mapOf("started" to true))
        }

        private fun dispatch(event: String, id: String?, success: Boolean) {
            val payload = JSONObject().apply {
                put("success", success)
                put("id", id)
            }

            NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
        }
    }
}
