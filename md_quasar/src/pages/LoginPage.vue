<template>
  <div class="login-page-container">
    <q-page class="window-height window-width row justify-center items-center">
      <q-card class="glass-card" style="width: 400px; max-width: 90vw;">
        <q-card-section class="text-center">
          <div class="text-h4 text-white q-mb-md">Hoş Geldiniz</div>
          <div class="text-subtitle1 text-grey-4">Giriş yapmak için devam edin</div>
        </q-card-section>

        <q-card-section>
          <q-form @submit.prevent="onSubmit" class="q-gutter-md">
            <q-input
              v-model="form.kullanici_adi"
              label="Kullanıcı Adı"
              dark
              dense
              outlined
              color="white"
              label-color="white"
              :disable="loading"
              autocomplete="username"
              clearable
              required
              bg-color="rgba(0,0,0,0.2)"
            >
              <template v-slot:prepend>
                <q-icon name="person" color="white" />
              </template>
            </q-input>

            <q-input
              v-model="form.parola"
              label="Parola"
              :type="isPasswordVisible ? 'text' : 'password'"
              dark
              dense
              outlined
              color="white"
              label-color="white"
              :disable="loading"
              autocomplete="current-password"
              clearable
              required
              bg-color="rgba(0,0,0,0.2)"
            >
              <template v-slot:prepend>
                <q-icon name="lock" color="white" />
              </template>
              <template v-slot:append>
                <q-icon
                  :name="isPasswordVisible ? 'visibility_off' : 'visibility'"
                  class="cursor-pointer"
                  color="white"
                  @click="isPasswordVisible = !isPasswordVisible"
                />
              </template>
            </q-input>

            <div class="q-mt-xl">
              <q-btn
                type="submit"
                color="white"
                text-color="primary"
                label="Giriş Yap"
                class="full-width"
                size="lg"
                unelevated
                :loading="loading"
              />
            </div>
            <div class="q-mt-md text-center">
              <q-btn
                flat
                dense
                no-caps
                color="white"
                label="Hesabınız yok mu? Kayıt Olun"
                @click="registerDialog = true"
              />
            </div>
          </q-form>
        </q-card-section>
      </q-card>

      <!-- Kayıt Ol Dialogu -->
      <q-dialog v-model="registerDialog">
        <q-card class="glass-card" style="min-width: 380px; max-width: 90vw;">
          <q-card-section class="text-center">
            <div class="text-h5 text-white">Kayıt Ol</div>
            <div class="text-subtitle2 text-grey-4">Yeni kullanıcı oluşturun</div>
          </q-card-section>
          <q-separator dark />
          <q-card-section>
            <q-form @submit.prevent="onRegister" class="q-gutter-md">
              <q-input
                v-model="registerForm.kullanici_adi"
                label="Kullanıcı Adı"
                dark
                dense
                outlined
                color="white"
                label-color="white"
                :disable="registering"
                clearable
                required
                bg-color="rgba(0,0,0,0.2)"
              >
                <template v-slot:prepend>
                  <q-icon name="person" color="white" />
                </template>
              </q-input>
              <q-input
                v-model="registerForm.parola"
                label="Parola"
                :type="isRegisterPasswordVisible ? 'text' : 'password'"
                dark
                dense
                outlined
                color="white"
                label-color="white"
                :disable="registering"
                clearable
                required
                bg-color="rgba(0,0,0,0.2)"
              >
                <template v-slot:prepend>
                  <q-icon name="lock" color="white" />
                </template>
                <template v-slot:append>
                  <q-icon
                    :name="isRegisterPasswordVisible ? 'visibility_off' : 'visibility'"
                    class="cursor-pointer"
                    color="white"
                    @click="isRegisterPasswordVisible = !isRegisterPasswordVisible"
                  />
                </template>
              </q-input>
            </q-form>
          </q-card-section>
          <q-separator dark />
          <q-card-actions align="right">
            <q-btn flat label="Vazgeç" color="white" v-close-popup :disable="registering" />
            <q-btn color="white" text-color="primary" unelevated :loading="registering" label="Kaydol" @click="onRegister" />
          </q-card-actions>
        </q-card>
      </q-dialog>
    </q-page>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'

const $q = useQuasar()
const router = useRouter()
const route = useRoute()

const form = reactive({
  kullanici_adi: '',
  parola: '',
})

const isPasswordVisible = ref(false)
const isRegisterPasswordVisible = ref(false)

const loading = ref(false)
const registerDialog = ref(false)
const registering = ref(false)
const registerForm = reactive({
  kullanici_adi: '',
  parola: '',
})

async function onSubmit() {
  if (!form.kullanici_adi || !form.parola) {
    $q.notify({ type: 'negative', message: 'Lütfen tüm alanları doldurun.' })
    return
  }
  loading.value = true
  try {
    // Basit sistem: kullanıcı listesini GET ile al, eşleşme var mı kontrol et
    const resp = await api.get('/kullanici-giris/')
    console.debug('[login] response:', resp?.status, resp?.data)
    const data = resp?.data

    // Farklı olası response şekillerini normalize et
    let users = []
    if (Array.isArray(data)) {
      users = data
    } else if (data && Array.isArray(data.data)) {
      users = data.data
    } else if (data && (data.user_name || data.username || data.kullanici_adi)) {
      users = [data]
    }

    const match = users.find((u) => {
      const uname = u.user_name ?? u.username ?? u.kullanici_adi
      const pwd = u.password ?? u.parola
      return String(uname) === String(form.kullanici_adi) && String(pwd) === String(form.parola)
    })

    if (match) {
      // Kimlik bilgisini sakla
      try {
        const uid = match.id ?? match.user_id
        const uname = match.user_name ?? match.username ?? match.kullanici_adi ?? form.kullanici_adi
        if (uid != null) localStorage.setItem('auth_user_id', String(uid))
        if (uname) localStorage.setItem('auth_user_name', String(uname))
        // Home'da pop-up göstermek için tetikleyici bayrak koy
        try {
          sessionStorage.setItem('zb_popup_trigger', '1')
        } catch {
          /* no-op: sessionStorage erişilemezse popup yine oturum bazlı çalışır */
        }
      } catch (e) {
        void e
      }

      localStorage.setItem('isAuthenticated', 'true')
      $q.notify({ type: 'positive', message: 'Giriş başarılı' })
      const redirect = route.query.redirect || '/'
      router.replace(redirect)
    } else {
      throw new Error('Kullanıcı adı veya şifre hatalı')
    }
  } catch (err) {
    // Ayrıntılı hata logu
    console.error('[login] error:', err?.response?.status, err?.response?.data, err)
    let serverMsg = ''
    const respData = err?.response?.data
    if (typeof respData === 'string') serverMsg = respData
    else if (respData?.message) serverMsg = respData.message
    else if (Array.isArray(respData) && respData.length) serverMsg = String(respData[0])
    else if (respData && typeof respData === 'object') serverMsg = JSON.stringify(respData)

    const msg = serverMsg || err?.message || 'Giriş başarısız'
    $q.notify({ type: 'negative', message: msg })
  } finally {
    loading.value = false
  }
}

async function onRegister() {
  if (!registerForm.kullanici_adi || !registerForm.parola) {
    $q.notify({ type: 'negative', message: 'Lütfen tüm alanları doldurun.' })
    return
  }
  registering.value = true
  try {
    const formBody = new URLSearchParams()
    formBody.append('user_name', registerForm.kullanici_adi)
    formBody.append('password', registerForm.parola)

    const resp = await api.post('/kullanici-giris/', formBody, {
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    })

    if (!(resp && resp.status >= 200 && resp.status < 300)) {
      throw new Error(resp?.data?.message || 'Kayıt başarısız')
    }

    // Başarılı kayıt sonrası, login alanlarını doldurup dialogu kapat
    form.kullanici_adi = registerForm.kullanici_adi
    form.parola = registerForm.parola
    $q.notify({ type: 'positive', message: 'Kayıt başarılı. Giriş bilgileri dolduruldu.' })
    registerDialog.value = false
  } catch (err) {
    const respData = err?.response?.data
    const msg = typeof respData === 'string'
      ? respData
      : (respData?.message || err?.message || 'Kayıt başarısız')
    $q.notify({ type: 'negative', message: msg })
  } finally {
    registering.value = false
  }
}
</script>

<style lang="scss" scoped>
.login-page-container {
  background: #1d2671; /* Fallback */
  background: -webkit-linear-gradient(to right, #c33764, #1d2671); /* Chrome 10-25, Safari 5.1-6 */
  background: linear-gradient(to right, #c33764, #1d2671); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */
}

.glass-card {
  background-color: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border-radius: 15px;
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.q-field__native, .q-field__label, .q-field__prepend {
  color: white !important;
}
</style>