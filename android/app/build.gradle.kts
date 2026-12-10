import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

// Firma de la versión publicada: la clave vive fuera del repositorio.
// Ruta por defecto: C:/Users/<usuario>/.secrets/motos-app-keystore.properties
// (storeFile, storePassword, keyAlias, keyPassword). Se puede cambiar con -PmotosKeystore=...
val keystoreFile: File = file(
    (project.findProperty("motosKeystore") as String?)
        ?: "${System.getProperty("user.home")}/.secrets/motos-app-keystore.properties"
)
val keystoreProps = Properties()
if (keystoreFile.exists()) keystoreFile.inputStream().use { keystoreProps.load(it) }

android {
    namespace = "com.exileware.motos"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.exileware.motos"
        // java.time (fechas de las reservas) sin desugaring: Android 8.0 o superior.
        minSdk = 26
        targetSdk = 34
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"

        // Servidor de la API. Por defecto producción; para el Laravel local desde el emulador:
        //   ./gradlew assembleDebug -PmotosWebUrl=http://10.0.2.2:8000/
        val webUrl = (project.findProperty("motosWebUrl") as String?) ?: "https://motos.exileware.com/"
        buildConfigField("String", "WEB_URL", "\"$webUrl\"")
    }

    signingConfigs {
        if (keystoreProps.getProperty("storeFile") != null) {
            create("release") {
                storeFile = file(keystoreProps.getProperty("storeFile"))
                storePassword = keystoreProps.getProperty("storePassword")
                keyAlias = keystoreProps.getProperty("keyAlias")
                keyPassword = keystoreProps.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.findByName("release")
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }

    compileOptions {
        // JDK 17 para compilar y ejecutar.
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    buildFeatures {
        // Activamos ViewBinding para acceder a las vistas sin findViewById.
        viewBinding = true
        // BuildConfig.WEB_URL (servidor de la API).
        buildConfig = true
    }
}

dependencies {
    // --- AndroidX y Material Design ---
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("com.google.android.material:material:1.12.0")
    implementation("androidx.constraintlayout:constraintlayout:2.1.4")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")
    implementation("androidx.recyclerview:recyclerview:1.3.2")

    // --- Lifecycle / ViewModel (capa MVVM) ---
    implementation("androidx.lifecycle:lifecycle-viewmodel-ktx:2.8.4")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.4")
    implementation("androidx.activity:activity-ktx:1.9.1")

    // --- Corrutinas (operaciones asíncronas) ---
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-android:1.8.1")

    // --- Retrofit + OkHttp + Gson (capa de red) ---
    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.squareup.retrofit2:converter-gson:2.11.0")
    implementation("com.squareup.okhttp3:okhttp:4.12.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.12.0")
    implementation("com.google.code.gson:gson:2.11.0")

    // --- Coil (fotos de las motos) ---
    implementation("io.coil-kt:coil:2.7.0")

    // --- Tests ---
    testImplementation("junit:junit:4.13.2")
    androidTestImplementation("androidx.test.ext:junit:1.2.1")
    androidTestImplementation("androidx.test.espresso:espresso-core:3.6.1")
}
