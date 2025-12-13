package com.securerelay.api

import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Query

data class LoginRequest(val email: String, val password: String)
data class LoginResponse(val token: String, val user_id: Int, val risk_score: Int?)

data class PendingTransaction(
    val id: Int, 
    val merchant_name: String, 
    val amount: String, 
    val status: String
)

data class ApproveRequest(val transaction_id: Int, val user_id: Int)
data class GenericResponse(val status: String)

interface ApiService {
    @POST("/api/auth/login")
    fun login(@Body request: LoginRequest): Call<LoginResponse>

    @GET("/api/payment/list")
    fun listPending(@Query("user_id") userId: Int): Call<List<PendingTransaction>>

    @POST("/api/payment/approve")
    fun approve(@Body request: ApproveRequest): Call<GenericResponse>
    
    @POST("/api/payment/reject")
    fun reject(@Body request: ApproveRequest): Call<GenericResponse>
}
