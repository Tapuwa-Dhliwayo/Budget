package com.octoplus.plugins.passkey

import android.content.Context
import android.os.Build
import androidx.credentials.CreatePublicKeyCredentialRequest
import androidx.credentials.CreatePublicKeyCredentialResponse
import androidx.credentials.CredentialManager
import androidx.credentials.GetCredentialRequest
import androidx.credentials.GetPublicKeyCredentialOption
import androidx.credentials.PublicKeyCredential
import androidx.credentials.exceptions.CreateCredentialCancellationException
import androidx.credentials.exceptions.CreateCredentialException
import androidx.credentials.exceptions.GetCredentialCancellationException
import androidx.credentials.exceptions.GetCredentialException
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import kotlinx.coroutines.runBlocking

object PasskeyFunctions {
    private const val MINIMUM_ANDROID_API = 28

    class IsAvailable(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            CredentialManager.create(context)

            return BridgeResponse.success(
                mapOf(
                    "available" to (Build.VERSION.SDK_INT >= MINIMUM_ANDROID_API),
                    "androidApi" to Build.VERSION.SDK_INT,
                    "provider" to "androidx.credentials",
                    "version" to "0.1.0",
                ),
            )
        }
    }

    class Create(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val optionsJson = parameters["optionsJson"] as? String
                ?: return missingOptionsError()

            return try {
                val response = runBlocking {
                    CredentialManager.create(activity).createCredential(
                        context = activity,
                        request = CreatePublicKeyCredentialRequest(optionsJson),
                    )
                }

                if (response !is CreatePublicKeyCredentialResponse) {
                    return BridgeResponse.error(
                        code = "UNSUPPORTED_CREDENTIAL",
                        message = "Credential Manager returned an unsupported registration response.",
                    )
                }

                BridgeResponse.success(
                    mapOf(
                        "credentialJson" to response.registrationResponseJson,
                        "type" to "public-key",
                    ),
                )
            } catch (exception: CreateCredentialCancellationException) {
                BridgeResponse.error(
                    code = "USER_CANCELLED",
                    message = "The passkey registration was cancelled.",
                )
            } catch (exception: CreateCredentialException) {
                BridgeResponse.error(
                    code = "CREATE_CREDENTIAL_FAILED",
                    message = exception.message ?: "Credential Manager could not create the passkey.",
                )
            }
        }
    }

    class Get(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val optionsJson = parameters["optionsJson"] as? String
                ?: return missingOptionsError()

            return try {
                val response = runBlocking {
                    CredentialManager.create(activity).getCredential(
                        context = activity,
                        request = GetCredentialRequest(
                            credentialOptions = listOf(
                                GetPublicKeyCredentialOption(optionsJson),
                            ),
                        ),
                    )
                }
                val credential = response.credential

                if (credential !is PublicKeyCredential) {
                    return BridgeResponse.error(
                        code = "UNSUPPORTED_CREDENTIAL",
                        message = "Credential Manager returned an unsupported authentication response.",
                    )
                }

                BridgeResponse.success(
                    mapOf(
                        "credentialJson" to credential.authenticationResponseJson,
                        "type" to "public-key",
                    ),
                )
            } catch (exception: GetCredentialCancellationException) {
                BridgeResponse.error(
                    code = "USER_CANCELLED",
                    message = "The passkey authentication was cancelled.",
                )
            } catch (exception: GetCredentialException) {
                BridgeResponse.error(
                    code = "GET_CREDENTIAL_FAILED",
                    message = exception.message ?: "Credential Manager could not retrieve a passkey.",
                )
            }
        }
    }

    private fun missingOptionsError(): Map<String, Any> {
        return BridgeResponse.error(
            code = "INVALID_PARAMETERS",
            message = "The optionsJson parameter is required.",
        )
    }
}
