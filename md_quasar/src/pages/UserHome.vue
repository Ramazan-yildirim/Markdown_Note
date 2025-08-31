<template>
  <q-page class="q-pa-md">
    <!-- Page Header -->
    <div class="row items-center justify-between q-mb-md">
      <h1 class="text-h5 text-weight-regular q-ma-none">Notlarım</h1>
      <div class="row items-center">
        <q-btn flat round icon="refresh" @click="fetchNotes" aria-label="Notları Yenile">
          <q-tooltip>Yenile</q-tooltip>
        </q-btn>
        <q-btn
          class="q-ml-sm"
          color="primary"
          icon="add"
          label="Yeni Not"
          @click="createNew"
          unelevated
        />
      </div>
    </div>

    <!-- Notes Grid -->
    <div v-if="notes.length > 0" class="notes-grid">
      <q-card
        v-for="note in notes"
        :key="note.id"
        class="note-card cursor-pointer"
        @click="editNote(note.id)"
      >
        <q-card-section>
          <div class="row items-start justify-between no-wrap">
            <div class="col">
              <div class="text-h6 text-weight-medium ellipsis">
                {{ note.title || 'İsimsiz Not' }}
              </div>
              <q-item-label caption class="text-grey-4 q-mt-xs">
                <q-icon name="event" class="q-mr-xs" />
                {{ formatDate(note.updated_at) }}
              </q-item-label>
            </div>
            <q-icon name="fab fa-markdown" size="sm" color="grey-5" class="q-ml-sm" />
          </div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <p class="note-preview">
            {{ getPreview(note.markdown_content) }}
          </p>
        </q-card-section>

        <q-space />

        <q-card-actions align="right" class="card-actions">
          <q-btn flat round dense icon="edit" color="white" @click.stop="editNote(note.id)">
            <q-tooltip class="bg-info">Düzenle</q-tooltip>
          </q-btn>
          <q-btn flat round dense icon="delete" color="pink-4" @click.stop="deleteNote(note.id)">
            <q-tooltip class="bg-negative">Sil</q-tooltip>
          </q-btn>
        </q-card-actions>
      </q-card>
    </div>

    <!-- Empty State -->
    <div v-else class="flex flex-center column text-center empty-state-container">
      <q-icon name="note_add" size="80px" color="grey-5" />
      <div class="text-h6 text-grey-7 q-mt-lg">Henüz bir not oluşturmadınız.</div>
      <p class="text-body1 text-grey-6 q-mt-sm">İlk notunuzu oluşturarak başlayın.</p>
      <q-btn
        color="primary"
        label="İlk Notu Oluştur"
        @click="createNew"
        class="q-mt-md"
        unelevated
        size="md"
      />
    </div>

    <!-- Login sonrası bir kez gösterilen kutlama görseli -->
    <q-dialog v-model="showCelebration" persistent transition-show="scale" transition-hide="scale">
      <q-card class="bg-dark text-white" style="max-width: 720px; width: 95vw; position: relative">
        <q-btn
          class="absolute"
          style="top: 6px; right: 6px"
          dense
          round
          flat
          icon="close"
          color="white"
          v-close-popup
        />
        <img
          :src="zaferSrc"
          alt="Kutlama"
          style="width: 100%; height: 100%; object-fit: cover; display: block"
        />
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted, onActivated } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'
import zaferImg from 'src/assets/bbayrak.jpg'

const router = useRouter()
const $q = useQuasar()

const notes = ref([])
const showCelebration = ref(false)
// Derleme sırasında çözümlenen asset yolu
const zaferSrc = zaferImg

async function fetchNotes() {
  try {
    // 1) İngilizce alias
    let resp = await api.get('/notes')
    let payload = resp?.data
    let items = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []

    // 2) Gerekirse Türkçe rotaya fallback
    if (!Array.isArray(items) || items.length === 0) {
      try {
        resp = await api.get('/notlar')
        payload = resp?.data
        items = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []
      } catch {
        // no-op, asıl hata blokta ele alınacak
      }
    }

    // Alan adlarını normalize et (markdown_content yoksa content/markdown'a bak)
    notes.value = Array.isArray(items)
      ? items.map((n) => ({
          ...n,
          markdown_content: n.markdown_content ?? n.content ?? n.markdown ?? '',
        }))
      : []
  } catch (err) {
    if (err?.response?.status === 401) {
      $q.notify({ type: 'warning', message: 'Oturum gerekli. Lütfen giriş yapın.' })
    } else if (err?.response?.status === 403) {
      $q.notify({ type: 'negative', message: 'Yetkiniz yok.' })
    } else {
      $q.notify({ type: 'negative', message: 'Notlar yüklenemedi' })
    }
  }
}

async function createNew() {
  try {
    const body = { title: 'Yeni Not', markdown_content: '# Yeni Not' }
    try {
      const resp = await api.post('/notes', body)
      const payload = resp?.data
      const note =
        payload && payload.data && typeof payload.data === 'object' ? payload.data : payload
      const newId = note?.id ?? note?.note_id
      if (newId == null) throw new Error('Geçersiz yanıt')
      $q.notify({ type: 'positive', message: 'Yeni not oluşturuldu' })
      router.push({ path: `/edit/${newId}` })
    } catch {
      const resp2 = await api.post('/notlar', body)
      const payload2 = resp2?.data
      const note2 =
        payload2 && payload2.data && typeof payload2.data === 'object' ? payload2.data : payload2
      const newId2 = note2?.id ?? note2?.note_id
      if (newId2 == null) throw new Error('Geçersiz yanıt (TR)')
      $q.notify({ type: 'positive', message: 'Yeni not oluşturuldu' })
      router.push({ path: `/edit/${newId2}` })
    }
  } catch (err) {
    const msg = err?.response?.data?.message || err?.message || 'Yeni not oluşturulamadı'
    $q.notify({ type: 'negative', message: msg })
  }
}

function editNote(id) {
  router.push({ path: `/edit/${id}` })
}

function deleteNote(id) {
  $q.dialog({
    title: 'Silme Onayı',
    message: 'Bu notu kalıcı olarak silmek istediğinizden emin misiniz?',
    cancel: {
      label: 'İptal',
      color: 'grey',
      flat: true,
    },
    ok: {
      label: 'Sil',
      color: 'negative',
    },
    persistent: true,
  }).onOk(async () => {
    try {
      // 1) Önce DELETE /notes dene
      let deleted = false
      try {
        await api.delete(`/notes/${id}`)
        deleted = true
      } catch {
        // 2) DELETE /notlar fallback
        try {
          await api.delete(`/notlar/${id}`)
          deleted = true
        } catch {
          // 3) CORS/405 olabilir: X-HTTP-Method-Override ile POST /notes
          try {
            await api.post(
              `/notes/${id}`,
              { _method: 'DELETE' },
              { headers: { 'X-HTTP-Method-Override': 'DELETE' } },
            )
            deleted = true
          } catch {
            // 4) POST override ile /notlar
            await api.post(
              `/notlar/${id}`,
              { _method: 'DELETE' },
              { headers: { 'X-HTTP-Method-Override': 'DELETE' } },
            )
            deleted = true
          }
        }
      }

      if (deleted) {
        // Listeyi yerelde güncelle (daha hızlı his) + arka planda tazele
        notes.value = notes.value.filter((n) => String(n.id) !== String(id))
        fetchNotes().catch(() => {})
        $q.notify({ type: 'positive', message: 'Not başarıyla silindi.' })
      }
    } catch (err) {
      const status = err?.response?.status
      const serverMsg = err?.response?.data?.message || err?.message
      if (status === 401) {
        $q.notify({ type: 'warning', message: 'Oturum gerekli. Lütfen giriş yapın.' })
      } else if (status === 403) {
        $q.notify({ type: 'negative', message: 'Bu notu silme yetkiniz yok.' })
      } else if (status === 404) {
        $q.notify({ type: 'warning', message: 'Not zaten bulunamadı.' })
      } else {
        $q.notify({
          type: 'negative',
          message: `Not silinemedi${serverMsg ? `: ${serverMsg}` : ''}`,
        })
      }
    }
  })
}

function formatDate(input) {
  if (!input) return 'Tarih bilgisi yok'
  try {
    const d = new Date(input)
    return isNaN(d.getTime())
      ? String(input)
      : d.toLocaleDateString('tr-TR', {
          year: 'numeric',
          month: 'long',
          day: 'numeric',
        })
  } catch {
    return String(input)
  }
}

function getPreview(content) {
  const text = String(content || '')
    .replace(/#+\s/g, '') // Başlıkları kaldır
    .replace(/\*\*/g, '') // Kalın/italik işaretlerini kaldır
    .replace(/\s+/g, ' ')
    .trim()
  if (!text) return 'İçerik yok...'
  return text.length > 120 ? text.slice(0, 120) + '…' : text
}

onMounted(fetchNotes)
onActivated(fetchNotes)

// Giriş tetikleyicisi mevcutsa önce onu kullan; aksi halde oturumda bir kez göster
onMounted(() => {
  try {
    const triggerKey = 'zb_popup_trigger'
    const shownKey = 'zb_popup_shown'
    if (sessionStorage.getItem(triggerKey) === '1') {
      showCelebration.value = true
      sessionStorage.removeItem(triggerKey)
      sessionStorage.setItem(shownKey, '1')
      return
    }
    if (!sessionStorage.getItem(shownKey)) {
      showCelebration.value = true
      sessionStorage.setItem(shownKey, '1')
    }
  } catch {
    // sessionStorage erişimi başarısızsa yok say
  }
})
</script>

<style lang="scss" scoped>
.notes-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1.5rem;
}

.note-card {
  // Frosted glass effect
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  color: white;

  transition:
    transform 0.2s,
    box-shadow 0.2s;
  display: flex;
  flex-direction: column;

  &:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    background: rgba(255, 255, 255, 0.1);
  }
}

.note-preview {
  font-size: 0.9rem;
  color: $grey-4;
  line-height: 1.5;
  height: 65px;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  line-clamp: 3; /* standard property for compatibility */
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
}

.card-actions {
  padding: 8px;
  opacity: 0;
  transition: opacity 0.2s;
}

.note-card:hover .card-actions {
  opacity: 1;
}

.empty-state-container {
  min-height: calc(100vh - 200px);
}
</style>
