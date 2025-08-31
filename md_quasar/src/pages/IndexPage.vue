<template>
  <q-page class="q-pa-md column">
    <q-toolbar class="page-toolbar" dense>
      <q-btn color="primary" icon="save" label="Kaydet" @click="saveMarkdown" />
      <q-btn class="q-ml-sm" color="negative" icon="picture_as_pdf" label="PDF İndir" @click="downloadPdf" />
    </q-toolbar>
    <q-splitter v-model="splitterModel" :limits="[50, 50]" class="fit-height">
      <template #before>
        <q-card flat bordered class="editor-card">
          <q-toolbar class="editor-toolbar">
            <q-btn-group flat>
              <q-btn dense flat icon="format_bold" @click="insertMarkdown('bold')" />
              <q-btn dense flat icon="format_italic" @click="insertMarkdown('italic')" />
              <q-btn dense flat icon="format_strikethrough" @click="insertMarkdown('strike')" />
              <q-btn dense flat icon="title" @click="insertMarkdown('h1')" />
              <q-btn dense flat icon="format_list_bulleted" @click="insertMarkdown('ul')" />
              <q-btn dense flat icon="format_list_numbered" @click="insertMarkdown('ol')" />
              <q-btn dense flat icon="code" @click="insertMarkdown('code')" />
            </q-btn-group>
          </q-toolbar>

          <q-separator />

          <div class="editor-wrapper">
            <div class="line-numbers" ref="lineNumbersRef">
              <div v-for="n in lineCount" :key="n">{{ n }}</div>
            </div>
            <textarea
              ref="mdInputRef"
              v-model="markdown"
              class="md-input"
              placeholder="# Başlık..."
              @scroll="syncScroll"
              @input="syncScroll"
              wrap="off"
            ></textarea>
          </div>
        </q-card>
      </template>

      <template #separator>
        <div class="separator"></div>
      </template>

      <template #after>
        <div class="pane pane-right">
          <div class="pane-header">Önizleme (A4)</div>
          <div class="preview-wrapper">
            <div v-for="(page, i) in htmlPages" :key="i" class="a4-page" v-html="page"></div>
          </div>
        </div>
      </template>
    </q-splitter>
  </q-page>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { useRoute, useRouter } from 'vue-router'
import { marked } from 'marked'
import { api } from 'boot/axios'
import jsPDF from 'jspdf'
import html2canvas from 'html2canvas'

const splitterModel = ref(50)
const $q = useQuasar()
const route = useRoute()
const router = useRouter()
const mdInputRef = ref(null)
const lineNumbersRef = ref(null)

const initialMarkdown = [
  '# Markdown Başlık',
  '',
  'Merhaba, bu bir örnek nottur. Bu notun içeriği, A4 sayfalarına sığacak şekilde otomatik olarak bölünecektir. Daha fazla içerik ekleyerek test edebilirsiniz.',
  '',
  '- Madde 1',
  '- Madde 2',
  '',
  '**Kalın** ve *italik* metin örneği.',
  '',
  '## Alt Başlık',
  '',
  '```js',
  '// Kod blokları da düzgün bir şekilde sayfalara ayrılır.',
  'function test() {',
  '  console.log("Bu bir testtir.");',
  '}',
  '```',
  '',
  '| Başlık 1 | Başlık 2 |',
  '|----------|----------|',
  '| İçerik 1 | İçerik 2 |',
  '',
  '> Alıntılar da burada yer alabilir.',
].join('\n')

const markdown = ref(initialMarkdown.repeat(5))
const currentId = ref(null)

const lineCount = computed(() => markdown.value.split('\n').length)

const html = computed(() => marked(markdown.value, { breaks: true, gfm: true }))
const htmlPages = ref([])

function insertMarkdown(type) {
  const textarea = mdInputRef.value
  if (!textarea) return

  const start = textarea.selectionStart
  const end = textarea.selectionEnd
  const selectedText = markdown.value.substring(start, end)
  let newText

  switch (type) {
    case 'bold':
      newText = `**${selectedText || 'kalın metin'}**`
      break
    case 'italic':
      newText = `*${selectedText || 'italik metin'}*`
      break
    case 'strike':
      newText = `~~${selectedText || 'üstü çizili'}~~`
      break
    case 'h1':
      newText = `# ${selectedText || 'Başlık 1'}`
      break
    case 'ul':
      newText = `- ${selectedText || 'liste öğesi'}`
      break
    case 'ol':
      newText = `1. ${selectedText || 'liste öğesi'}`
      break
    case 'code':
      newText = '```\n' + (selectedText || 'kod bloğu') + '\n```'
      break
    default:
      return
  }

  const before = markdown.value.substring(0, start)
  const after = markdown.value.substring(end)
  markdown.value = before + newText + after

  nextTick(() => {
    textarea.focus()
    textarea.selectionStart = textarea.selectionEnd = start + newText.length
  })
}

async function paginateHtml() {
  htmlPages.value = []
  await nextTick()

  const container = document.createElement('div')
  container.innerHTML = html.value

  const measureWrapper = document.createElement('div')
  Object.assign(measureWrapper.style, {
    position: 'fixed',
    left: '-99999px',
    top: '-99999px',
    visibility: 'hidden',
    pointerEvents: 'none',
  })

  const page = document.createElement('div')
  // Görünür önizleme ile TAM AYNI metrikleri yakalamak için aynı sınıfı kullan
  // Böylece tipografi, boşluklar, satır aralıkları uyumlu olur.
  page.className = 'a4-page'

  measureWrapper.appendChild(page)
  document.body.appendChild(measureWrapper)

  await nextTick()
  const pageHeight = page.clientHeight

  const pushPage = () => {
    htmlPages.value.push(page.innerHTML)
    page.innerHTML = ''
  }

  const EPS = 1 // px tolerans
  const fits = () => page.scrollHeight <= pageHeight + EPS

  function appendTextWithSplit(text) {
    const span = document.createElement('span')
    page.appendChild(span)
    const words = text.split(/(\s+)/)
    let buf = ''
    for (const w of words) {
      span.textContent = buf + w
      if (!fits()) {
        span.textContent = buf
        pushPage()
        const newSpan = document.createElement('span')
        page.appendChild(newSpan)
        buf = w
        newSpan.textContent = buf
        if (!fits()) {
          pushPage()
          const another = document.createElement('span')
          page.appendChild(another)
          another.textContent = buf
        }
      } else {
        buf = span.textContent
      }
    }
  }

  function appendNodeWithSplit(node) {
    if (node.nodeType === Node.TEXT_NODE) {
      const t = (node.textContent || '').trim()
      if (t.length === 0) return
      appendTextWithSplit(t)
      return
    }

    let clone = node.cloneNode(false)
    page.appendChild(clone)
    if (!fits()) {
      page.removeChild(clone)
      pushPage()
      page.appendChild(clone)
    }

    const children = Array.from(node.childNodes)
    for (const child of children) {
      if (child.nodeType === Node.TEXT_NODE) {
        const raw = child.textContent || ''
        if (!raw.trim()) {
          clone.appendChild(document.createTextNode(raw))
          continue
        }
        const words = raw.split(/(\s+)/)
        let temp = document.createTextNode('')
        clone.appendChild(temp)
        for (const w of words) {
          temp.textContent = (temp.textContent || '') + w
          if (!fits()) {
            temp.textContent = (temp.textContent || '').slice(0, -w.length)
            pushPage()
            const newClone = clone.cloneNode(false)
            page.appendChild(newClone)
            temp = document.createTextNode(w)
            newClone.appendChild(temp)
            clone = newClone
            if (!fits()) {
              pushPage()
              const cont = clone.cloneNode(false)
              page.appendChild(cont)
              clone = cont
            }
          }
        }
      } else if (child.nodeType === Node.ELEMENT_NODE) {
        const childClone = child.cloneNode(true)
        clone.appendChild(childClone)
        if (!fits()) {
          clone.removeChild(childClone)
          pushPage()
          const newClone = clone.cloneNode(false)
          page.appendChild(newClone)
          clone = newClone
          appendNodeWithSplit(child)
        }
      }
    }
  }

  const blocks = Array.from(container.childNodes).filter(
    (n) => n.nodeType !== 3 || n.textContent.trim() !== '',
  )

  if (blocks.length === 0) {
    document.body.removeChild(measureWrapper)
    return
  }

  for (const node of blocks) {
    appendNodeWithSplit(node)
  }

  if (page.innerHTML.trim().length > 0) {
    pushPage()
  }

  document.body.removeChild(measureWrapper)
}

watch(
  html,
  () => {
    paginateHtml()
  },
  { immediate: true },
)

function syncScroll(event) {
  const editor = event.target
  if (lineNumbersRef.value) {
    lineNumbersRef.value.scrollTop = editor.scrollTop
  }
}

function titleFromMarkdown(content) {
  const firstHeading = (content.split('\n').find((l) => /^\s*#\s+/.test(l)) || '')
    .replace(/^\s*#\s+/, '')
    .trim()
  return firstHeading || 'İsimsiz'
}

async function downloadPdf() {
  try {
    // Sayfalar render edilmiş olsun
    await nextTick()
    const pageNodes = Array.from(document.querySelectorAll('.a4-page'))
    if (!pageNodes.length) {
      $q.notify({ type: 'warning', message: 'Önizleme sayfası bulunamadı' })
      return
    }

    const pdf = new jsPDF('p', 'mm', 'a4')
    const pdfWidth = 210

    for (let i = 0; i < pageNodes.length; i++) {
      const node = pageNodes[i]
      const canvas = await html2canvas(node, {
        scale: 2,
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false,
      })
      const imgData = canvas.toDataURL('image/png')
      const props = pdf.getImageProperties(imgData)
      const pdfHeight = (props.height * pdfWidth) / props.width

      if (i > 0) pdf.addPage('a4', 'p')
      pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight)
    }

    const filename = `${titleFromMarkdown(markdown.value)}.pdf`
    pdf.save(filename)
    $q.notify({ type: 'positive', message: 'PDF indiriliyor...' })
  } catch {
    $q.notify({ type: 'negative', message: 'PDF oluşturulamadı' })
  }
}

async function saveMarkdown() {
  const content = markdown.value || ''
  const title = titleFromMarkdown(content)
  try {
    if (!currentId.value) {
      // CREATE: önce /notes, hata olursa /notlar
      try {
        const resp = await api.post('/notes', { title, markdown_content: content })
        const payload = resp?.data
        const note = payload && payload.data && typeof payload.data === 'object' ? payload.data : payload
        const newId = note?.id ?? note?.note_id ?? null
        if (newId == null) throw new Error('Geçersiz oluşturma yanıtı')
        currentId.value = String(newId)
        router.replace({ path: `/edit/${currentId.value}` })
      } catch {
        const resp2 = await api.post('/notlar', { title, markdown_content: content })
        const payload2 = resp2?.data
        const note2 = payload2 && payload2.data && typeof payload2.data === 'object' ? payload2.data : payload2
        const newId2 = note2?.id ?? note2?.note_id ?? null
        if (newId2 == null) throw new Error('Geçersiz oluşturma yanıtı (TR)')
        currentId.value = String(newId2)
        router.replace({ path: `/edit/${currentId.value}` })
      }
    } else {
      // UPDATE: önce /notes/:id, hata olursa /notlar/:id
      try {
        await api.put(`/notes/${currentId.value}`, { title, markdown_content: content })
      } catch {
        await api.put(`/notlar/${currentId.value}`, { title, markdown_content: content })
      }
    }
    // Son taslağı isterseniz ayrıca saklayın (opsiyonel)
    try {
      localStorage.setItem('md_latest', content)
    } catch {
      /* no-op */
    }
    $q.notify({ type: 'positive', message: 'Kaydedildi', timeout: 1500 })
  } catch {
    $q.notify({ type: 'negative', message: 'Kaydetme başarısız', timeout: 2000 })
  }
}

// auto-resize kaldırıldı; sabit yükseklik ve scroll senkronizasyonu kullanılıyor

async function loadById(id) {
  try {
    let resp = await api.get(`/notes/${id}`)
    let payload = resp?.data
    // { data: {...} } veya direkt obje
    const note = payload && payload.data && typeof payload.data === 'object' ? payload.data : payload
    const content = note?.markdown_content ?? note?.content ?? note?.markdown ?? ''
    markdown.value = String(content)
    currentId.value = id
  } catch {
    // Türkçe alias ile tekrar dene
    try {
      let resp2 = await api.get(`/notlar/${id}`)
      let payload2 = resp2?.data
      const note2 = payload2 && payload2.data && typeof payload2.data === 'object' ? payload2.data : payload2
      const content2 = note2?.markdown_content ?? note2?.content ?? note2?.markdown ?? ''
      markdown.value = String(content2)
      currentId.value = id
      return
    } catch {
      // ignore
    }
    // bulunamazsa yeni doküman gibi davran
    currentId.value = null
    markdown.value = ''
  }
}

onMounted(() => {
  const id = route.params.id
  if (id) {
    loadById(String(id))
  }
})

watch(
  () => route.params.id,
  (newId) => {
    if (newId) loadById(String(newId))
  },
)
</script>

<style>
/* Global styles for rendered markdown and A4 page layout */
.a4-page h1,
.a4-page h2,
.a4-page h3,
.a4-page h4 {
  margin: 12px 0 8px;
}
.a4-page p {
  margin: 8px 0;
  line-height: 1.5;
}
.a4-page ul,
.a4-page ol {
  margin: 8px 0 8px 18px;
}
.a4-page pre {
  background: #f6f8fa;
  padding: 12px;
  border-radius: 6px;
  overflow-x: auto;
}
.a4-page code {
  font-family:
    ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New',
    monospace;
}
.a4-page pre code {
  background: transparent;
  padding: 0;
}
.a4-page > :first-child {
  margin-top: 0 !important;
}
.a4-page > :last-child {
  margin-bottom: 0 !important;
}
.a4-page blockquote {
  margin: 1em 0;
  padding-left: 1em;
  border-left: 4px solid #ddd;
  color: #666;
}
.a4-page table {
  border-collapse: collapse;
  width: 100%;
  margin: 1em 0;
}
.a4-page th,
.a4-page td {
  border: 1px solid #ddd;
  padding: 8px;
}
.a4-page th {
  background-color: #f2f2f2;
  font-weight: bold;
}

/* A4 page layout for display */
.a4-page {
  width: 210mm;
  height: 297mm;
  background: white;
  color: #111;
  margin: 0 auto 8mm auto;
  box-shadow: 0 0 1mm rgba(0, 0, 0, 0.1);
  border: 1px solid rgba(0, 0, 0, 0.06);
  padding: 15mm;
  box-sizing: border-box;
  overflow: hidden;
}

@media print {
  .q-page,
  .q-page .preview-wrapper {
    overflow: visible !important;
    background: transparent;
  }
  .a4-page {
    height: auto;
    min-height: 0;
    box-shadow: none;
    border: none;
    margin: 0;
    page-break-after: always;
  }
  .a4-page:last-child {
    page-break-after: auto;
  }
  @page {
    size: A4;
    margin: 12mm;
  }
}
</style>

<style scoped>
/* Scoped component styles */
.fit-height {
  height: calc(100vh - 72px - 32px);
} /* Adjust for header and padding */
.pane {
  height: 100%;
  display: flex;
  flex-direction: column;
}
.pane-header {
  font-weight: 600;
  margin-bottom: 8px;
  color: #eee;
}
.pane-right {
  padding-left: 12px;
}
.page-toolbar {
  background: transparent;
  padding: 0 0 8px 0;
}
.separator {
  width: 2px;
  background: rgba(255, 255, 255, 0.3);
  height: 100%;
}
.preview-wrapper {
  overflow: auto;
  height: 100%;
  padding: 16px;
  background: #3a3a3a;
  border-radius: 4px;
}

.editor-card {
  background-color: #1e1e1e;
  color: #d4d4d4;
  display: flex;
  flex-direction: column;
  height: 100%;
  margin-right: 12px;
}

.editor-toolbar {
  background-color: #252526;
  color: #ccc;
}

.editor-wrapper {
  display: flex;
  flex-grow: 1;
  /* overflow: hidden; */ /* This was the cause of the scrolling issue */
  background-color: #1e1e1e; /* keep dark background behind textarea */
}

.line-numbers {
  width: 40px;
  padding: 16px 4px;
  text-align: right;
  font-family:
    ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New',
    monospace;
  font-size: 14px;
  line-height: 1.5;
  color: #858585;
  background-color: #1e1e1e;
  overflow-y: auto;
  user-select: none;
  -ms-overflow-style: none; /* IE and Edge */
  scrollbar-width: none; /* Firefox */
}
.line-numbers::-webkit-scrollbar {
  display: none;
}

.md-input {
  flex-grow: 1;
  font-family:
    ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New',
    monospace;
  font-size: 14px;
  line-height: 1.5;
  padding: 16px;
  background-color: #1e1e1e; /* avoid transparent so scroll doesn't show page bg */
  color: #d4d4d4;
  border: none;
  outline: none;
  resize: none;
  width: 100%;
  height: 100%;
  overflow-y: auto;
}
</style>
