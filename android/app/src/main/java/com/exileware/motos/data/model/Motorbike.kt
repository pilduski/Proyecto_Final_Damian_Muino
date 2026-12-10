package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

data class Motorbike(
    val id: Int,
    val name: String,
    val model: String?,
    @SerializedName("manufactured_at") val manufacturedAt: String?,
    @SerializedName("photo_url") val photoUrl: String?,
    @SerializedName("is_broken") val isBroken: Boolean,
    val observations: String?
) {
    /** Texto del desplegable del formulario. */
    override fun toString(): String = if (model.isNullOrBlank()) name else "$name · $model"
}
