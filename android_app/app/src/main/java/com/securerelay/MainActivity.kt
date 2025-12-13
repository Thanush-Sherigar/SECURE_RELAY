package com.securerelay

import android.os.Bundle
import android.widget.Button
import android.widget.EditText
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import com.securerelay.api.ApiService
import com.securerelay.api.ApproveRequest
import com.securerelay.api.GenericResponse
import com.securerelay.api.LoginRequest
import com.securerelay.api.LoginResponse
import com.securerelay.api.PendingTransaction
import com.securerelay.api.RetrofitClient
import kotlinx.coroutines.*
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import java.util.concurrent.Executor

class MainActivity : AppCompatActivity() {

    private lateinit var tvStatus: TextView
    private lateinit var btnLogin: Button
    private lateinit var etEmail: EditText
    private var userId: Int = -1
    private var token: String? = null
    
    private lateinit var executor: Executor
    private lateinit var biometricPrompt: BiometricPrompt
    private lateinit var promptInfo: BiometricPrompt.PromptInfo

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        tvStatus = findViewById(R.id.tvStatus)
        btnLogin = findViewById(R.id.btnLogin)
        etEmail = findViewById(R.id.etEmail)

        setupBiometric()

        btnLogin.setOnClickListener {
            val email = etEmail.text.toString()
            // Mock password for prototype simplicity
            login(email, "password123")
        }
    }

    private fun setupBiometric() {
        executor = ContextCompat.getMainExecutor(this)
        biometricPrompt = BiometricPrompt(this, executor,
            object : BiometricPrompt.AuthenticationCallback() {
                override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                    super.onAuthenticationSucceeded(result)
                    approveCurrentTransaction()
                }

                override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                    super.onAuthenticationError(errorCode, errString)
                    Toast.makeText(applicationContext, "Auth Error: $errString", Toast.LENGTH_SHORT).show()
                }
            })

        promptInfo = BiometricPrompt.PromptInfo.Builder()
            .setTitle("Confirm Payment")
            .setSubtitle("Authenticate to approve this transaction")
            .setNegativeButtonText("Cancel")
            .build()
    }

    private fun login(email: String, pass: String) {
        val call = RetrofitClient.instance.login(LoginRequest(email, pass))
        call.enqueue(object : Callback<LoginResponse> {
            override fun onResponse(call: Call<LoginResponse>, response: Response<LoginResponse>) {
                if (response.isSuccessful) {
                    val body = response.body()
                    userId = body?.user_id ?: -1
                    token = body?.token
                    tvStatus.text = "Logged In. Risk Score: ${body?.risk_score}\nWaiting for transactions..."
                    startPolling()
                } else {
                    tvStatus.text = "Login Failed"
                }
            }

            override fun onFailure(call: Call<LoginResponse>, t: Throwable) {
                tvStatus.text = "Error: ${t.message}"
            }
        })
    }

    private var currentTransactionId: Int? = null

    private fun startPolling() {
        Thread {
            while (userId != -1) {
                pollForTransactions()
                Thread.sleep(5000) // Poll every 5s
            }
        }.start()
    }

    private fun pollForTransactions() {
        val call = RetrofitClient.instance.listPending(userId)
        try {
            val response = call.execute() // Sync call in thread
            if (response.isSuccessful) {
                val list = response.body() ?: emptyList()
                if (list.isNotEmpty()) {
                    val tx = list[0]
                    // If we haven't prompted for this one yet
                    if (currentTransactionId != tx.id) {
                        currentTransactionId = tx.id
                        runOnUiThread {
                            tvStatus.text = "APPROVAL REQUEST:\n${tx.merchant_name} - $${tx.amount}"
                            biometricPrompt.authenticate(promptInfo)
                        }
                    }
                }
            }
        } catch (e: Exception) {
            e.printStackTrace()
        }
    }

    private fun approveCurrentTransaction() {
        val txId = currentTransactionId ?: return
        val call = RetrofitClient.instance.approve(ApproveRequest(txId, userId))
        call.enqueue(object : Callback<GenericResponse> {
            override fun onResponse(call: Call<GenericResponse>, response: Response<GenericResponse>) {
                tvStatus.text = "Transaction Approved!"
                currentTransactionId = null
            }

            override fun onFailure(call: Call<GenericResponse>, t: Throwable) {
                tvStatus.text = "Approval Failed: ${t.message}"
            }
        })
    }
}
