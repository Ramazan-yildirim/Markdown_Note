<template>
  <q-layout view="lHh Lpr lFf" class="layout-container">
    <q-header class="glass-header" bordered>
      <q-toolbar>
        <!-- Sol Taraf: Avatar ve Kullanıcı Adı -->
        <div class="row items-center">
          <q-avatar color="secondary" text-color="white" size="md" class="q-mr-sm">
            {{ userInitials }}
          </q-avatar>
          <div class="text-weight-medium">{{ userName }}</div>
        </div>

        <!-- Orta: Başlık -->
        <q-toolbar-title class="app-title absolute-center">
          MarkdownNote
        </q-toolbar-title>

        <q-space />

        <!-- Sağ Taraf: Çıkış Butonu -->
        <q-btn
          unelevated
          no-caps
          class="logout-btn"
          label="Çıkış"
          @click="onLogout"
        />
      </q-toolbar>
    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'

const router = useRouter()
const $q = useQuasar()

// Kullanıcı adı: localStorage'dan oku; yoksa yedek göster
const userName = ref('Kullanıcı')

onMounted(() => {
  try {
    const stored = localStorage.getItem('auth_user_name')
    if (stored && stored.trim()) {
      userName.value = stored.trim()
    }
  } catch {
    /* no-op */
  }
})

const userInitials = computed(() => {
  const names = userName.value.split(' ')
  if (names.length > 1) {
    return `${names[0][0]}${names[names.length - 1][0]}`.toUpperCase()
  }
  return userName.value.substring(0, 2).toUpperCase()
})

function onLogout() {
  localStorage.clear()
  $q.notify({ type: 'info', message: 'Çıkış yapıldı' })
  router.replace('/login')
}
</script>

<style lang="scss" scoped>
.layout-container {
  background: #1d2671; /* Fallback */
  background: -webkit-linear-gradient(to right, #c33764, #1d2671); /* Chrome 10-25, Safari 5.1-6 */
  background: linear-gradient(to right, #c33764, #1d2671); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */
}

.glass-header {
  background-color: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  color: white;
}

.glass-header .q-toolbar {
  min-height: 72px;
  padding: 0 24px;
}

.app-title {
  font-size: 24px;
  font-weight: 700;
  // absolute-center ile ortalandığı için text-align'a gerek yok
}

.logout-btn {
  background-color: #e94b6a !important;
  color: white !important;
  border-radius: 8px;
  font-weight: 600;
  transition: background-color 0.3s ease;
}

.logout-btn:hover {
  background-color: #d83a56 !important;
}
</style>
