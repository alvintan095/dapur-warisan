/* =========================================================
   Dapur Warisan — Interaksi Antarmuka (app.js)

   Seluruh data dirender oleh PHP di server dan setiap perubahan dikirim lewat
   <form method="post"> biasa (pola Post/Redirect/Get). Skrip ini hanya mengurus
   perilaku tampilan: toast, dialog, tab, validasi sisi klien, salin ke clipboard,
   porsi & timer, baris bahan dinamis, pemilih menu, dan centang daftar belanja.
   Tidak ada fetch/XHR ke server.
   ========================================================= */

/* =========================================================
   1. ALAT BANTU DOM & FORMAT
   ========================================================= */
function $(selector, root) { return (root || document).querySelector(selector) }
function $all(selector, root) { return Array.from((root || document).querySelectorAll(selector)) }
function on(selector, event, handler) {
  var el = $(selector)
  if (el) el.addEventListener(event, handler)
}
function refreshIcons() { if (window.lucide) lucide.createIcons() }

function formatTime(minutes) {
  if (minutes < 60) return minutes + ' mnt'
  var rest = minutes % 60
  return Math.floor(minutes / 60) + ' jam' + (rest ? ' ' + rest + ' mnt' : '')
}
function formatQty(n) {
  if (Math.abs(n - Math.round(n)) < 0.001) return String(Math.round(n))
  return n.toFixed(n < 10 ? 1 : 0).replace('.', ',')
}
function formatRupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID') }


/* =========================================================
   2. NOTIFIKASI (TOAST) — pesan flash dari server & pesan sisi klien
   ========================================================= */
var toastTimer = null
function showToast(el, duration) {
  el.hidden = false
  el.classList.remove('rise'); void el.offsetWidth; el.classList.add('rise')
  clearTimeout(toastTimer)
  toastTimer = setTimeout(function () { el.hidden = true }, duration)
}
function toast(message, isError) {
  var el = $('#toast')
  if (!el) return
  el.innerHTML = '<i data-lucide="' + (isError ? 'circle-x' : 'circle-check') + '"></i><span></span>'
  $('span', el).textContent = message
  el.classList.toggle('is-error', !!isError)
  el.setAttribute('role', isError ? 'alert' : 'status')
  refreshIcons()
  showToast(el, 2800)
}
on('#toast', 'click', function () { this.hidden = true })


/* =========================================================
   3. DIALOG, KONFIRMASI, CETAK & SALIN
   ========================================================= */
document.addEventListener('click', function (e) {
  var opener = e.target.closest('[data-open]')
  if (opener) {
    var dialog = $(opener.dataset.open)
    if (dialog && dialog.showModal) dialog.showModal()
    return
  }
  if (e.target.closest('[data-print]')) { window.print(); return }

  var copy = e.target.closest('[data-copy]')
  if (copy) copyText(copy.dataset.copy, copy.dataset.copyDone || 'Disalin')
})

$all('dialog.modal').forEach(function (dialog) {
  dialog.addEventListener('click', function (e) {
    if (e.target === dialog || e.target.closest('[data-close]')) dialog.close()
  })
})

/* Konfirmasi sebelum aksi yang tidak bisa dibatalkan: <form data-confirm="..."> atau <button data-confirm="..."> */
document.addEventListener('click', function (e) {
  var button = e.target.closest('button[data-confirm]')
  if (button && !window.confirm(button.dataset.confirm)) e.preventDefault()
}, true)
document.addEventListener('submit', function (e) {
  var form = e.target
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    e.preventDefault()
    return
  }
  // Cegah kiriman ganda
  if (form.method.toLowerCase() === 'post' && !e.defaultPrevented) {
    setTimeout(function () {
      $all('button[type=submit], button:not([type])', form).forEach(function (b) { b.disabled = true })
    }, 0)
  }
})
/* Saat kembali lewat tombol Back (bfcache), aktifkan lagi tombol yang tadi dinonaktifkan */
window.addEventListener('pageshow', function (e) {
  if (e.persisted) $all('button[disabled]').forEach(function (b) { b.disabled = false })
})

function copyText(text, doneMessage) {
  var fallback = function () {
    var area = document.createElement('textarea')
    area.value = text
    area.setAttribute('readonly', '')
    area.style.position = 'fixed'
    area.style.opacity = '0'
    document.body.append(area)
    area.select()
    try { document.execCommand('copy') } catch (err) {}
    area.remove()
    toast(doneMessage)
  }
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(text).then(function () { toast(doneMessage) }, fallback)
  } else {
    fallback()
  }
}


/* =========================================================
   4. MODE GELAP (preferensi disimpan di localStorage)
   ========================================================= */
function paintDarkSwitch() {
  var sw = $('#dark-switch')
  if (sw) sw.setAttribute('aria-checked', document.documentElement.classList.contains('dark'))
}
on('#dark-switch', 'click', function () {
  var isDark = document.documentElement.classList.toggle('dark')
  try { localStorage.setItem('dapur-warisan-dark', isDark ? '1' : '0') } catch (err) {}
  paintDarkSwitch()
})


/* =========================================================
   5. MASUK / DAFTAR / KATA SANDI
   ========================================================= */
$all('[data-tab]').forEach(function (tab) {
  tab.addEventListener('click', function () {
    var mode = tab.dataset.tab
    $all('[data-tab]').forEach(function (t) {
      t.classList.toggle('is-active', t === tab)
      t.setAttribute('aria-selected', t === tab)
    })
    $all('[data-pane]').forEach(function (pane) { pane.hidden = pane.dataset.pane !== mode })
    var title = $('#auth-title')
    var subtitle = $('#auth-subtitle')
    if (title) title.textContent = title.dataset[mode]
    if (subtitle) subtitle.textContent = subtitle.dataset[mode]
    document.title = (mode === 'daftar' ? 'Daftar' : 'Masuk') + ' — Dapur Warisan'
  })
})

$all('[data-toggle-password]').forEach(function (button) {
  button.addEventListener('click', function () {
    var input = $('input', button.parentNode)
    if (!input) return
    var show = input.type === 'password'
    input.type = show ? 'text' : 'password'
    button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')
    button.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '"></i>'
    refreshIcons()
  })
})


/* =========================================================
   6. KOLEKSI RESEP — filter dikirim lewat GET
   ========================================================= */
on('#filter-toggle', 'click', function () {
  var panel = $('#filters')
  panel.hidden = !panel.hidden
  this.setAttribute('aria-expanded', !panel.hidden)
  this.classList.toggle('btn-primary', !panel.hidden)
  this.classList.toggle('btn-secondary', panel.hidden)
})
$all('[data-auto-submit]').forEach(function (field) {
  field.addEventListener('change', function () { field.form.submit() })
})
on('#max-time', 'input', function (e) {
  $('#max-time-label').textContent = 'Waktu masak maks: ' + formatTime(Number(e.target.value))
})


/* =========================================================
   7. DETAIL RESEP — porsi, centang bahan, pilihan chip, timer
   ========================================================= */
var servings = $('[data-servings]')
if (servings) {
  var baseServings = Number(servings.dataset.base) || 1
  var currentServings = baseServings
  var paintServings = function () {
    $('[data-servings-value]', servings).textContent = currentServings + ' porsi'
    $all('[data-qty]').forEach(function (el) {
      el.textContent = formatQty(Number(el.dataset.qty) * currentServings / baseServings)
    })
  }
  $all('[data-servings-step]', servings).forEach(function (b) {
    b.addEventListener('click', function () {
      currentServings = Math.max(1, currentServings + Number(b.dataset.servingsStep))
      paintServings()
    })
  })
}
$all('[data-check]').forEach(function (button) {
  button.addEventListener('click', function () { button.classList.toggle('is-checked') })
})

/* Chip berisi radio button: sorot pilihan yang aktif */
$all('[data-chip-group]').forEach(function (group) {
  group.addEventListener('change', function () {
    $all('.chip', group).forEach(function (chip) { chip.classList.toggle('is-active', $('input', chip).checked) })
  })
})

var timer = { left: 0, running: false, interval: null }
function paintTimer() {
  var mm = String(Math.floor(timer.left / 60)).padStart(2, '0')
  var ss = String(timer.left % 60).padStart(2, '0')
  $('#timer-display').textContent = mm + ':' + ss
  $('#timer-run').textContent = timer.running ? 'Jeda' : 'Mulai'
}
function stopTimer() { clearInterval(timer.interval); timer.interval = null }
function startTimer() {
  stopTimer()
  timer.interval = setInterval(function () {
    timer.left = Math.max(0, timer.left - 1)
    if (timer.left === 0) {
      stopTimer()
      timer.running = false
      toast('Waktu memasak selesai!')
    }
    paintTimer()
  }, 1000)
}
on('#detail-timer', 'click', function () {
  stopTimer()
  timer.left = (Number(this.dataset.minutes) || 30) * 60
  timer.running = false
  paintTimer()
})
on('#timer-run', 'click', function () {
  if (timer.left === 0) return
  timer.running = !timer.running
  timer.running ? startTimer() : stopTimer()
  paintTimer()
})
on('#timer-minus', 'click', function () { timer.left = Math.max(60, timer.left - 300); paintTimer() })
on('#timer-plus', 'click', function () { timer.left += 300; paintTimer() })
on('#modal-timer', 'close', function () { stopTimer(); timer.running = false })


/* =========================================================
   8. FORMULIR RESEP — baris bahan & langkah, foto, stepper, validasi
   ========================================================= */
var recipeForm = $('#recipe-form')
if (recipeForm) {
  var ingredientRows = $('#ingredient-rows')
  var stepRows = $('#step-rows')
  var nextIngredient = Number(ingredientRows.dataset.nextIndex) || 0

  var numberSteps = function () {
    $all('.step-row', stepRows).forEach(function (row, i) {
      $('.step-num', row).textContent = i + 1
      $('textarea', row).setAttribute('aria-label', 'Langkah ' + (i + 1))
    })
  }
  var fromTemplate = function (id, index) {
    var html = $('#' + id).innerHTML.replace(/__INDEX__/g, String(index))
    var wrap = document.createElement('div')
    wrap.innerHTML = html.trim()
    return wrap.firstElementChild
  }

  on('#add-ingredient', 'click', function () {
    var row = fromTemplate('tpl-ingredient-row', nextIngredient++)
    ingredientRows.append(row)
    refreshIcons()
    $('.ing-name', row).focus()
  })
  on('#add-step', 'click', function () {
    var row = fromTemplate('tpl-step-row', 0)
    stepRows.append(row)
    numberSteps()
    refreshIcons()
    $('textarea', row).focus()
  })
  recipeForm.addEventListener('click', function (e) {
    var remove = e.target.closest('[data-remove-row]')
    if (!remove) return
    remove.closest('.ingredient-row, .step-row').remove()
    numberSteps()
  })

  /* Urutkan langkah dengan seret & lepas */
  var draggedStep = null
  stepRows.addEventListener('dragstart', function (e) {
    draggedStep = e.target.closest('.step-row')
    if (draggedStep) draggedStep.classList.add('is-dragging')
  })
  stepRows.addEventListener('dragend', function () {
    if (draggedStep) draggedStep.classList.remove('is-dragging')
    draggedStep = null
    numberSteps()
  })
  stepRows.addEventListener('dragover', function (e) {
    var row = e.target.closest('.step-row')
    if (!draggedStep || !row || row === draggedStep) return
    e.preventDefault()
    var rows = $all('.step-row', stepRows)
    var before = rows.indexOf(draggedStep) > rows.indexOf(row)
    stepRows.insertBefore(draggedStep, before ? row : row.nextSibling)
  })
  numberSteps()

  /* Stepper angka (waktu masak & porsi) */
  $all('.stepper', recipeForm).forEach(function (stepper) {
    var input = $('input', stepper)
    var step = Number(stepper.dataset.step) || 1
    $all('button', stepper).forEach(function (b) {
      b.addEventListener('click', function () {
        var next = (Number(input.value) || 0) + step * Number(b.dataset.dir)
        input.value = Math.min(Number(input.max) || 9999, Math.max(Number(input.min) || 1, next))
      })
    })
  })

  /* Pratinjau foto (file tetap dikirim lewat <input type="file" name="foto">) */
  var photoInput = $('#photo-input')
  var dropzone = $('#dropzone')
  var showPhoto = function (file) {
    if (!file) return
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) < 0) {
      toast('Format foto harus JPG, PNG, atau WEBP', true)
      photoInput.value = ''
      return
    }
    if (file.size > 2 * 1024 * 1024) {
      toast('Ukuran foto maksimal 2 MB', true)
      photoInput.value = ''
      return
    }
    var reader = new FileReader()
    reader.onload = function () {
      $('#dropzone-img').src = reader.result
      $('#dropzone-img').hidden = false
      $('#dropzone-text').hidden = true
    }
    reader.readAsDataURL(file)
  }
  photoInput.addEventListener('change', function () { showPhoto(photoInput.files[0]) })
  dropzone.addEventListener('dragover', function (e) { e.preventDefault(); dropzone.classList.add('is-dragging') })
  dropzone.addEventListener('dragleave', function () { dropzone.classList.remove('is-dragging') })
  dropzone.addEventListener('drop', function (e) {
    e.preventDefault()
    dropzone.classList.remove('is-dragging')
    if (!e.dataTransfer.files.length) return
    try { photoInput.files = e.dataTransfer.files } catch (err) { return }
    showPhoto(photoInput.files[0])
  })

  /* Validasi sisi klien (server tetap memvalidasi ulang) */
  recipeForm.addEventListener('submit', function (e) {
    var errors = {}
    var title = recipeForm.elements.judul
    var hasIngredient = $all('.ing-name', ingredientRows).some(function (i) { return i.value.trim() })
    var hasStep = $all('textarea', stepRows).some(function (t) { return t.value.trim() })
    if (title && !title.value.trim()) errors.title = true
    if (!hasIngredient) errors.ingredients = 'Tambahkan minimal satu bahan'
    if (!hasStep) errors.steps = 'Tambahkan minimal satu langkah'
    $all('[data-error]', recipeForm).forEach(function (el) { el.textContent = errors[el.dataset.error] || '' })
    if (title) title.classList.toggle('has-error', !!errors.title)
    $('#ingredients-card').classList.toggle('has-error', !!errors.ingredients)
    $('#steps-card').classList.toggle('has-error', !!errors.steps)
    if (Object.keys(errors).length) {
      e.preventDefault()
      e.stopImmediatePropagation()
      toast(errors.title ? 'Judul resep wajib diisi' : 'Masih ada isian yang perlu dilengkapi', true)
    }
  })
}


/* =========================================================
   9. MENU MINGGUAN — tab hari (ponsel) & pemilih resep
   ========================================================= */
$all('[data-day-tab]').forEach(function (tab) {
  tab.addEventListener('click', function () {
    $all('[data-day-tab]').forEach(function (t) { t.classList.toggle('is-active', t === tab) })
    $all('[data-day-panel]').forEach(function (p) { p.hidden = p.dataset.dayPanel !== tab.dataset.dayTab })
  })
})

var pickForm = $('#pick-form')
function filterPickList() {
  var query = $('#pick-search').value.trim().toLowerCase()
  var shown = 0
  $all('#pick-list > li').forEach(function (li) {
    var match = li.dataset.title.indexOf(query) >= 0
    li.hidden = !match
    if (match) shown++
  })
  $('#pick-empty').hidden = shown > 0
}
if (pickForm) {
  document.addEventListener('click', function (e) {
    var slot = e.target.closest('[data-pick]')
    if (!slot) return
    pickForm.elements.tanggal.value = slot.dataset.tanggal
    pickForm.elements.waktu_makan.value = slot.dataset.waktu
    pickForm.elements.jenis_hidangan.value = slot.dataset.jenis
    $('#pick-title').textContent = 'Pilih ' + slot.dataset.jenisLabel.toLowerCase() + ' · ' + slot.dataset.label

    // Resep dengan kategori yang cocok untuk jenis hidangan ini ditampilkan lebih dulu
    var suggest = (slot.dataset.saran || '').split('|')
    var list = $('#pick-list')
    var items = $all('li', list)
    items.forEach(function (li, i) { li.dataset.order = li.dataset.order || i })
    items.sort(function (a, b) {
      var sa = suggest.indexOf(a.dataset.cat) >= 0 ? 0 : 1
      var sb = suggest.indexOf(b.dataset.cat) >= 0 ? 0 : 1
      return sa - sb || a.dataset.order - b.dataset.order
    })
    items.forEach(function (li) {
      $('.pick-suggest', li).hidden = suggest.indexOf(li.dataset.cat) < 0
      list.append(li)
    })

    $('#pick-search').value = ''
    filterPickList()
    $('#modal-pick').showModal()
    $('#pick-search').focus()
  })
  on('#pick-search', 'input', filterPickList)
  // Enter di kolom pencarian tidak boleh mengirim formulir tanpa resep
  on('#pick-search', 'keydown', function (e) { if (e.key === 'Enter') e.preventDefault() })
}


/* =========================================================
   10. DAFTAR BELANJA — centang & barang tambahan disimpan per tab (sessionStorage)
   ========================================================= */
var shopGroups = $('#shop-groups')
if (shopGroups) {
  var SHOP_KEY = 'dapur-warisan-belanja-' + shopGroups.dataset.week
  var EXTRA_PRICE = 5000 // perkiraan harga per kemasan barang tambahan
  var shop = { checked: [], extra: [] }
  try {
    var saved = JSON.parse(sessionStorage.getItem(SHOP_KEY) || 'null')
    if (saved && Array.isArray(saved.checked)) shop.checked = saved.checked
    if (saved && Array.isArray(saved.extra)) shop.extra = saved.extra
  } catch (err) {}

  var saveShop = function () {
    try { sessionStorage.setItem(SHOP_KEY, JSON.stringify(shop)) } catch (err) {}
  }
  var extraCost = function (item) { return EXTRA_PRICE * Math.max(1, Math.ceil(item.qty || 1)) }

  var renderExtras = function () {
    var list = $('#shop-extra-list')
    list.innerHTML = ''
    shop.extra.forEach(function (item) {
      var li = $('#tpl-shop-extra').content.firstElementChild.cloneNode(true)
      var button = $('button', li)
      button.dataset.key = item.key
      button.dataset.cost = extraCost(item)
      button.dataset.copyLine = '- ' + item.name + ' ' + formatQty(item.qty) + ' ' + item.unit
      $('.check-name', li).textContent = item.name
      $('.check-sub', li).textContent = '± ' + formatRupiah(extraCost(item)) + ' (estimasi)'
      $('.qty', li).textContent = formatQty(item.qty)
      $('.unit', li).textContent = item.unit
      list.append(li)
    })
    var total = shop.extra.reduce(function (sum, i) { return sum + extraCost(i) }, 0)
    $('#shop-extra-summary').textContent = shop.extra.length + ' barang · ' + formatRupiah(total)
    $('#shop-extra-group').hidden = !shop.extra.length
    refreshIcons()
  }

  var paintShop = function () {
    var items = $all('[data-shop-item]', shopGroups)
    var done = 0
    var cost = 0
    var remaining = 0
    items.forEach(function (b) {
      var checked = shop.checked.indexOf(b.dataset.key) >= 0
      var itemCost = Number(b.dataset.cost) || 0
      b.classList.toggle('is-checked', checked)
      b.setAttribute('aria-pressed', checked)
      cost += itemCost
      if (checked) done++
      else remaining += itemCost
    })
    $('#shop-done').textContent = done
    $('#shop-total').textContent = items.length
    $('#shop-progress').style.width = (items.length ? (done / items.length) * 100 : 0) + '%'
    $('#shop-cost').textContent = formatRupiah(cost)
    $('#shop-remaining').textContent = 'Sisa belum dibeli: ' + formatRupiah(remaining)
    $('#shop-empty').hidden = items.length > 0
  }

  shopGroups.addEventListener('click', function (e) {
    var button = e.target.closest('[data-shop-item]')
    if (!button) return
    var key = button.dataset.key
    var index = shop.checked.indexOf(key)
    if (index >= 0) shop.checked.splice(index, 1)
    else shop.checked.push(key)
    saveShop()
    paintShop()
  })

  on('#shop-add', 'submit', function (e) {
    e.preventDefault()
    var form = e.target
    var name = form.elements.extra.value.trim()
    var qty = parseFloat(String(form.elements.qty.value).replace(',', '.'))
    if (!name) return
    if (!(qty > 0)) { toast('Jumlah barang harus lebih dari 0', true); return }
    shop.extra.push({ key: 'extra-' + Date.now(), name: name, qty: qty, unit: form.elements.unit.value || 'kemasan' })
    saveShop()
    form.reset()
    renderExtras()
    paintShop()
    toast('"' + name + '" ditambahkan ke daftar belanja')
  })

  on('#shop-share', 'click', function () {
    var lines = $all('[data-shop-item]', shopGroups).map(function (b) { return b.dataset.copyLine })
    if (!lines.length) { toast('Daftar belanja masih kosong', true); return }
    copyText('Daftar Belanja\n' + lines.join('\n'), 'Daftar belanja disalin')
  })

  on('#shop-reset', 'click', function () {
    shop = { checked: [], extra: [] }
    saveShop()
    renderExtras()
    paintShop()
    toast('Centang dan barang tambahan dihapus')
  })

  renderExtras()
  paintShop()
}


/* =========================================================
   11. INISIALISASI
   ========================================================= */
paintDarkSwitch()
refreshIcons()
var flashToast = $('#toast[data-flash]')
if (flashToast) showToast(flashToast, 4500)
