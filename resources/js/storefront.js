const STORAGE_KEY = 'cafepos-state';
const HISTORY_KEY = 'cafepos-history';
const HISTORY_LIMIT = 25;
const POLL_INTERVAL = 8000;

const products = new Map();
document.querySelectorAll('[data-product]').forEach((card) => {
	if (!products.has(card.dataset.id)) {
		products.set(card.dataset.id, {
			id: card.dataset.id,
			name: card.dataset.name,
			category: card.dataset.category,
			price: Number(card.dataset.price),
			stock: Number(card.dataset.stock),
			image: card.querySelector('img').src,
		});
	}
});

const readSavedState = () => {
	try {
		const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
		return {
			cart: saved.cart && typeof saved.cart === 'object' ? saved.cart : {},
			order: saved.order && typeof saved.order === 'object' ? saved.order : null,
		};
	} catch {
		return { cart: {}, order: null };
	}
};

const readHistory = () => {
	try {
		const saved = JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
		return Array.isArray(saved) ? saved.filter((entry) => entry && entry.publicId) : [];
	} catch {
		return [];
	}
};

const state = readSavedState();
let history = readHistory();

const rememberOrder = (order) => {
	history = [order, ...history.filter((entry) => entry.publicId !== order.publicId)].slice(0, HISTORY_LIMIT);
	localStorage.setItem(HISTORY_KEY, JSON.stringify(history));
	// Pesanan aktif disalin ke riwayat supaya status di daftar tidak basi
	// setelah pembayaran diverifikasi kasir.
	if (state.order?.publicId === order.publicId) state.order = order;
};

const forgetOrder = (publicId) => {
	history = history.filter((entry) => entry.publicId !== publicId);
	localStorage.setItem(HISTORY_KEY, JSON.stringify(history));
	if (state.order?.publicId === publicId) {
		state.order = null;
		openOrderId = null;
		saveState();
	}
};

let activeCategory = 'Semua';
let activeHomeCategory = 'Semua';
const HOME_LIMIT = 8;
let currentScreen = 'home';
let previousScreen = 'home';
// Penanda kartu yang sedang dibuka di layar status (dipakai untuk label
// "sedang dilihat"); bukan penentu apakah detail ditampilkan.
let openOrderId = null;
let toastTimer;
let pollTimer;
const screens = [...document.querySelectorAll('[data-screen-section]')];
const validScreens = new Set(screens.map((section) => section.id.replace('screen-', '')));

const saveState = () => localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
const formatPrice = (amount) => `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`;
const cartEntries = () => Object.entries(state.cart)
	.map(([id, quantity]) => ({ product: products.get(id), quantity: Number(quantity) }))
	.filter((entry) => entry.product && entry.quantity > 0);
const subtotal = () => cartEntries().reduce((sum, entry) => sum + entry.product.price * entry.quantity, 0);
const itemCount = () => cartEntries().reduce((sum, entry) => sum + entry.quantity, 0);
const gateEnabled = document.body.dataset.paymentGate !== '0';
const orderUnpaid = () => gateEnabled && Boolean(state.order) && state.order.paymentStatus !== 'paid';
// Bukti bayar tidak berguna lagi setelah kasir menandai lunas.
const canUploadProof = () => Boolean(state.order) && state.order.paymentStatus !== 'paid';

/**
 * Isi kotak bukti pembayaran di `root`: pratinjau berkas yang sudah dikirim
 * dan form unggah kalau pesanan belum lunas. Form dilengkapi di sini, bukan
 * di Blade, karena alamat unggah memuat public_id pesanan.
 */
function syncProof(root, order) {
	const wrap = root.querySelector('[data-proof-wrap]');
	if (!wrap || !order) return;

	const qrisOnly = order.payment === 'QRIS';
	wrap.hidden = qrisOnly && !order.proofUrl && !canUploadProof();

	const link = wrap.querySelector('[data-proof-link]');
	const image = wrap.querySelector('[data-proof-image]');
	const status = wrap.querySelector('[data-proof-status]');
	const form = wrap.querySelector('[data-proof-form]');
	const input = wrap.querySelector('[data-proof-input]');
	const submit = wrap.querySelector('[data-proof-submit]');

	if (order.proofUrl) {
		link.hidden = false;
		link.href = order.proofUrl;
		// PDF tidak bisa dipratinjau sebagai gambar; biarkan tautannya saja.
		const isPdf = order.proofUrl.toLowerCase().endsWith('.pdf');
		image.hidden = isPdf;
		if (!isPdf) image.src = order.proofUrl;
		status.textContent = isPdf
			? 'Berkas PDF sudah diterima. Ketuk untuk membuka.'
			: 'Bukti sudah dikirim. Kasir akan memeriksanya.';
	} else {
		link.hidden = true;
		image.hidden = true;
		image.removeAttribute('src');
		status.textContent = 'Belum ada bukti. Kirim foto struk atau tangkapan layar transfer.';
	}

	form.hidden = !canUploadProof();
	if (!canUploadProof()) {
		input.value = '';
		return;
	}
	form.action = `/orders/${encodeURIComponent(order.publicId)}/payment-proof`;
	submit.disabled = input.files.length === 0;
}
const stageOf = (order) => {
	if (!order) return 'none';
	if (order.status === 'completed') return 'completed';
	return order.paymentStatus === 'paid' ? 'preparing' : 'unpaid';
};
const STAGE_LABEL = { unpaid: 'Belum bayar', preparing: 'Diproses', completed: 'Selesai' };
const STAGE_CLASS = {
	unpaid: 'badge-danger',
	preparing: 'badge-info',
	completed: 'badge-success',
};

function showToast(message, type = 'success') {
	const toast = document.querySelector('#toast');
	if (!toast) return;
	toast.textContent = message;
	toast.dataset.error = String(type === 'error');
	toast.dataset.visible = 'true';
	window.clearTimeout(toastTimer);
	toastTimer = window.setTimeout(() => {
		toast.dataset.visible = 'false';
	}, 3200);
}

function renderCart() {
	const cartItems = document.querySelector('#cartItems');
	const entries = cartEntries();

	const markup = entries.map(({ product, quantity }) => `
		<article class="grid grid-cols-[70px_minmax(0,1fr)_auto] items-center gap-[13px] rounded border border-line bg-white p-[11px] max-[700px]:grid-cols-[62px_minmax(0,1fr)_auto] max-[700px]:gap-2.5 max-[700px]:p-[9px]">
			<img class="size-[70px] rounded-sm object-cover max-[700px]:size-[62px]" src="${product.image}" alt="${product.name}">
			<div>
				<h2 class="mb-1 font-display text-xs font-bold">${product.name}</h2>
				<span class="text-[10px] font-bold text-forest-deep">${formatPrice(product.price)}</span>
				<div class="mt-[9px] inline-flex items-center gap-3 rounded-sm border border-[#e9ede7] bg-[#f9faf7] p-1" aria-label="Jumlah ${product.name}">
					<button type="button" class="size-5 cursor-pointer rounded-sm border-0 bg-white font-bold text-forest" data-quantity="${product.id}" data-change="-1" aria-label="Kurangi ${product.name}">−</button>
					<span class="min-w-2.5 text-center text-[10px]">${quantity}</span>
					<button type="button" class="size-5 cursor-pointer rounded-sm border-0 bg-white font-bold text-forest" data-quantity="${product.id}" data-change="1" aria-label="Tambah ${product.name}" ${quantity >= product.stock ? 'disabled' : ''}>+</button>
				</div>
			</div>
			<button class="cursor-pointer self-start border-0 bg-none text-[17px] text-[#a1aaa2]" type="button" data-remove="${product.id}" aria-label="Hapus ${product.name}">×</button>
		</article>`).join('');

	cartItems.innerHTML = markup;
	document.querySelector('[data-sheet-items]').innerHTML = markup;

	const amount = subtotal();
	const tax = Math.round(amount * 0.1);
	const count = itemCount();

	document.querySelector('#emptyCart').hidden = count > 0;
	document.querySelector('#cartLayout').hidden = count === 0;
	document.querySelector('[data-clear-cart]').hidden = count === 0;
	document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = count; });
	document.querySelectorAll('[data-summary-count]').forEach((label) => { label.textContent = `${count} item`; });
	document.querySelectorAll('[data-subtotal]').forEach((label) => { label.textContent = formatPrice(amount); });
	document.querySelectorAll('[data-tax]').forEach((label) => { label.textContent = formatPrice(tax); });
	document.querySelectorAll('[data-total]').forEach((label) => { label.textContent = formatPrice(amount + tax); });
}

function renderOrder() {
	const hasOrder = Boolean(state.order);
	const chip = document.querySelector('#orderStatusChip');
	const stage = stageOf(state.order);
	const paid = stage === 'preparing' || stage === 'completed';
	const completed = stage === 'completed';
	chip.textContent = hasOrder ? STAGE_LABEL[stage] : 'Belum ada';
	chip.dataset.active = String(hasOrder);
	chip.className = 'rounded-sm border border-[#e8ebe5] bg-white px-[9px] py-[7px] text-[9px] text-[#829087] data-[active=true]:border-[#d9ecdf] data-[active=true]:bg-[#edf7f0] data-[active=true]:text-forest';
	if (hasOrder) {
		chip.className = `rounded-sm px-[9px] py-[7px] text-[9px] font-bold ${STAGE_CLASS[stage]}`;
	}

	document.querySelector('[data-order-dot]').hidden = !orderUnpaid();
	if (!hasOrder) return;

	document.querySelector('#orderNumber').textContent = state.order.number;
	document.querySelector('#displayCustomerName').textContent = state.order.customerName;
	document.querySelector('#orderTotal').textContent = state.order.total ? formatPrice(state.order.total) : '-';

	document.querySelector('#statusOverline').textContent = completed
		? 'PESANAN SELESAI'
		: (paid ? 'PESANAN SEDANG DIPROSES' : 'MENUNGGU VERIFIKASI PEMBAYARAN');
	document.querySelector('#statusTitle').textContent = completed
		? 'Pesananmu sudah selesai!'
		: (paid ? 'Pesananmu sedang disiapkan!' : 'Pesananmu menunggu verifikasi kasir');
	document.querySelector('#statusDescription').textContent = completed
		? 'Terima kasih sudah memesan di CafePOS. Sampai jumpa lagi!'
		: (paid ? 'Pembayaran lunas. Kasir sedang menyiapkan pesananmu.' : 'Selesaikan pembayaran di kasir. Pesanan diproses setelah kasir menandai lunas.');

	// QRIS: kunci keputusan pada metode pembayaran, bukan pada cabang
	// lunas/belum. Tanpa ini, halaman yang statusnya baru diambil dari server
	// bisa kehilangan kode QR-nya. Kueri dibatasi ke panel ini karena kotak
	// QRIS juga dipakai layar menunggu.
	const detail = document.querySelector('#ordersDetail');
	const isQris = state.order.payment === 'QRIS';
	detail.querySelector('[data-qris-wrap]').hidden = !isQris;
	detail.querySelector('[data-non-qris-wrap]').hidden = isQris;
	detail.querySelector('[data-non-qris-wrap] strong').textContent = paid ? 'Pembayaran lunas' : 'Bayar di kasir';
	detail.querySelector('[data-non-qris-wrap] small').textContent = paid
		? 'Terima kasih. Pembayaran pesanan ini sudah diverifikasi kasir.'
		: 'Tunjukkan nomor pesanan ini ke kasir untuk menyelesaikan pembayaran.';

	const note = document.querySelector('#paymentNote');
	document.querySelector('#paymentNoteTitle').textContent = paid ? 'Pembayaran lunas' : 'Bayar di kasir';
	document.querySelector('#paymentNoteCopy').textContent = paid
		? 'Terima kasih. Pembayaran pesanan ini sudah diverifikasi kasir.'
		: 'Tunjukkan nomor pesanan ini ke kasir untuk menyelesaikan pembayaran.';
	note.hidden = isQris && !paid;
	note.classList.toggle('border-[#dfece2]', paid);
	note.classList.toggle('bg-[#eff6f0]', paid);
	note.classList.toggle('border-[#f3e2cd]', !paid);
	note.classList.toggle('bg-[#fdf6ec]', !paid);

	document.querySelector('#statusBadge').textContent = completed ? '✓' : (paid ? '◐' : '◷');
	document.querySelector('#statusBadge').classList.toggle('bg-apricot', !paid);
	document.querySelector('#statusBadge').classList.toggle('bg-forest', paid);

	syncProof(detail, state.order);
}

function renderWaiting() {
	const order = state.order;
	if (!order) return;
	const isQris = order.payment === 'QRIS';
	const title = document.querySelector('#waitingTitle');
	const copy = document.querySelector('#waitingCopy');

	if (stageOf(order) === 'completed') {
		title.textContent = 'Pesananmu sudah selesai';
		copy.textContent = 'Terima kasih sudah memesan di CafePOS!';
	}

	// Layar menunggu punya kotak QRIS sendiri; #noOrder di panel detail tidak
	// dipakai di sini.
	document.querySelector('#screen-waiting [data-qris-wrap]').hidden = !isQris;
	document.querySelector('#screen-waiting [data-non-qris-wrap]').hidden = isQris;
	document.querySelector('#waitingOrderNumber').textContent = order.number;
	document.querySelector('#waitingCustomerName').textContent = order.customerName;
	document.querySelector('#waitingTotal').textContent = order.total ? formatPrice(order.total) : '-';

	syncProof(document.querySelector('#screen-waiting'), order);
}

function orderCard(entry) {
	const stage = stageOf(entry);
	const open = entry.publicId === openOrderId;
	return `
		<article class="surface p-3.5" data-order-card="${entry.publicId}">
			<button type="button" data-order-open="${entry.publicId}"
				class="flex w-full cursor-pointer items-start justify-between gap-2 border-0 bg-none p-0 text-left">
				<span class="min-w-0">
					<span class="block text-[9px] font-bold text-[#88928a]">${entry.number}</span>
					<h2 class="m-0 truncate font-display text-xs font-bold">${entry.customerName}</h2>
				</span>
				<span class="${STAGE_CLASS[stage]}">${STAGE_LABEL[stage]}</span>
			</button>
			<div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-[10px] text-muted">
				<span>${entry.total ? formatPrice(entry.total) : '-'}</span>
				<button type="button" class="cursor-pointer border-0 bg-none p-0 text-[10px] font-bold text-forest" data-order-open="${entry.publicId}">${open ? 'Sedang dilihat' : 'Lihat status →'}</button>
			</div>
		</article>`;
}

function renderOrderList() {
	const list = document.querySelector('#ordersList');
	list.innerHTML = history.map(orderCard).join('');

	const empty = history.length === 0;
	list.hidden = empty;
	document.querySelector('#ordersEmpty').hidden = !empty;
}

function renderHistory() {
	const list = document.querySelector('[data-history-list]');
	list.innerHTML = history.map((entry) => {
		const stage = stageOf(entry);
		return `
			<article class="surface p-3.5">
				<div class="flex items-start justify-between gap-2">
					<div class="min-w-0">
						<span class="text-[9px] font-bold text-[#88928a]">${entry.number}</span>
						<h2 class="m-0 truncate font-display text-xs font-bold">${entry.customerName}</h2>
					</div>
					<span class="${STAGE_CLASS[stage]}">${STAGE_LABEL[stage]}</span>
				</div>
				<div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-[10px] text-muted">
					<span>${entry.total ? formatPrice(entry.total) : '-'}</span>
					<button type="button" class="cursor-pointer border-0 bg-none p-0 text-[10px] font-bold text-forest" data-history-open="${entry.publicId}">Lihat status →</button>
				</div>
			</article>`;
	}).join('');
	list.hidden = history.length === 0;
	const emptyDevice = document.querySelector('#emptyDeviceOrders');
	if (emptyDevice) emptyDevice.hidden = history.length > 0;
}

function showOrderDetail(publicId) {
	openOrderId = publicId;
	state.order = history.find((entry) => entry.publicId === publicId) || state.order;
	saveState();
	document.querySelector('#ordersListView').hidden = true;
	document.querySelector('#ordersDeviceList').hidden = true;
	document.querySelector('#ordersDetail').hidden = false;
	renderOrder();
	renderOrderList();
	refreshOrderStatus({ quiet: true });
}

function showOrderList() {
	openOrderId = null;
	document.querySelector('#ordersDetail').hidden = true;
	document.querySelector('#ordersListView').hidden = false;
	document.querySelector('#ordersDeviceList').hidden = false;
	renderOrderList();
	renderHistory();
}

function stopPolling() {
	window.clearInterval(pollTimer);
	pollTimer = undefined;
}

function startPolling() {
	stopPolling();
	if (orderUnpaid()) pollTimer = window.setInterval(() => refreshOrderStatus({ quiet: true }), POLL_INTERVAL);
}

async function refreshOrderStatus({ quiet = false } = {}) {
	if (!state.order?.publicId) return;

	try {
		const response = await fetch(`/orders/${encodeURIComponent(state.order.publicId)}/status`, {
			headers: { Accept: 'application/json' },
		});
		// Pesanan lama yang sudah tidak ada di server tidak boleh mengunci
		// pelanggan di halaman status selamanya.
		if (response.status === 404 || response.status === 410) {
			forgetOrder(state.order.publicId);
			showOrderList();
			showToast('Pesanan ini tidak ada lagi. Silakan pesan ulang.');
			showScreen('menu', { remember: false });
			return;
		}
		if (!response.ok) throw new Error('Status pesanan tidak dapat diperbarui.');
		const result = await response.json();
		const wasPaid = state.order.paymentStatus === 'paid';

		// Salin semua kolom yang dikirim server. `payment` penting: tanpa itu
		// pesanan QRIS yang dipulihkan dari riwayat kehilangan kode QR-nya.
		state.order.payment = result.payment ?? state.order.payment;
		state.order.customerName = result.customer_name ?? state.order.customerName;
		state.order.paymentStatus = result.payment_status;
		state.order.status = result.status;
		state.order.total = result.total;
		state.order.stage = result.stage;
		state.order.proofUrl = result.payment_proof_url ?? null;
		saveState();

		rememberOrder(state.order);

		renderOrder();
		renderWaiting();
		renderOrderList();

		if (result.payment_status === 'paid') {
			// Layar menunggu ikut berubah saat lunas, jadi tidak perlu
			// memindahkan pelanggan ke layar lain tanpa diminta.
			stopPolling();
			if (!wasPaid && !quiet) showToast('Pembayaran diverifikasi. Pesananmu diproses!');
		} else if (!quiet) {
			showToast('Pesanan masih menunggu verifikasi pembayaran kasir');
		}
	} catch (error) {
		if (!quiet) showToast(error.message || 'Koneksi gagal. Coba perbarui status lagi.', 'error');
	}
}

function showScreen(screen, { remember = true } = {}) {
	// Selama pesanan belum lunas, pelanggan hanya boleh berada di layar
	// menunggu dan daftar pesanannya sendiri.
	if (orderUnpaid() && screen !== 'waiting' && screen !== 'orders') {
		screen = 'waiting';
	}
	if (!validScreens.has(screen)) return;

	const target = document.querySelector(`#screen-${screen}`);
	if (remember && currentScreen !== screen) previousScreen = currentScreen;
	currentScreen = screen;

	screens.forEach((section) => { section.hidden = section !== target; });
	document.querySelectorAll('[data-nav]').forEach((link) => {
		link.dataset.active = String(link.dataset.screen === screen || (screen === 'cart' && link.dataset.screen === 'menu'));
	});

	closeCartSheet({ settle: false });
	if (screen === 'cart' || screen === 'payment') renderCart();
	// Halaman pesanan selalu dibuka sebagai daftar riwayat; status satu
	// pesanan hanya muncul setelah pelanggan mengetuknya.
	if (screen === 'orders') {
		renderOrder();
		showOrderList();
	}
	if (screen === 'waiting') {
		renderOrder();
		renderWaiting();
	}
	if (orderUnpaid()) startPolling();
	else stopPolling();

	window.scrollTo({ top: 0, behavior: 'smooth' });
}

/* ---------- Popup keranjang ---------- */

const cartSheet = document.querySelector('#cartSheet');
const cartSheetPanel = cartSheet.querySelector('[data-sheet-panel]');
const cartSheetSummary = cartSheet.querySelector('[data-sheet-summary]');
const cartSummaryHost = document.querySelector('#cartSummaryHost');
const cartSummary = document.querySelector('[data-cart-summary]');

const compactLayout = () => window.matchMedia('(max-width: 700px)').matches;

// Di ponsel panel ringkasan lebih baik hidup di popup: satu tempat untuk
// mengubah jumlah, membaca total, dan lanjut bayar. Memindahkan simpulnya
// (bukan menyalin) menjaga id catatan & nilai input tetap tunggal.
function mountCartSummary() {
	const host = compactLayout() ? cartSheetSummary : cartSummaryHost;
	if (cartSummary.parentElement !== host) host.append(cartSummary);
}

function openCartSheet({ pushHistory = true } = {}) {
	if (!cartSheet) return;
	mountCartSummary();
	cartSheet.hidden = false;
	if (pushHistory) window.history.pushState({ cartSheet: true }, '');
	requestAnimationFrame(() => {
		cartSheet.dataset.open = 'true';
		cartSheetPanel.dataset.open = 'true';
	});
	document.body.style.overflow = 'hidden';
}

// { settle: false } melepas kunci gulir langsung tanpa menunggu animasi —
// dipakai saat pengguna pindah layar, supaya body tidak ikut terkunci.
function closeCartSheet({ settle = true } = {}) {
	if (!cartSheet || cartSheet.hidden) return;
	cartSheet.dataset.open = 'false';
	cartSheetPanel.dataset.open = 'false';
	document.body.style.overflow = '';
	if (!settle) {
		cartSheet.hidden = true;
		return;
	}
	window.setTimeout(() => {
		if (cartSheet.dataset.open === 'false') cartSheet.hidden = true;
	}, 300);
}

function leaveCartSheet() {
	closeCartSheet();
	if (window.history.state?.cartSheet) window.history.back();
}

window.addEventListener('popstate', () => {
	if (cartSheet && !cartSheet.hidden && cartSheet.dataset.open === 'true') closeCartSheet();
});

function addToCart(id) {
	const product = products.get(id);
	const quantity = Number(state.cart[id]) || 0;
	if (!product || quantity >= product.stock) {
		showToast(product ? `Stok ${product.name} tidak mencukupi` : 'Menu tidak tersedia', 'error');
		return;
	}
	state.cart[id] = quantity + 1;
	saveState();
	renderCart();
	showToast(`${product.name} ditambahkan ke keranjang`);
}

document.addEventListener('click', (event) => {
	const addButton = event.target.closest('[data-add]');
	if (addButton) {
		event.stopPropagation();
		addToCart(addButton.dataset.add);
		return;
	}

	const quantityButton = event.target.closest('[data-quantity]');
	if (quantityButton) {
		const id = quantityButton.dataset.quantity;
		const quantity = (Number(state.cart[id]) || 0) + Number(quantityButton.dataset.change);
		if (quantity > (products.get(id)?.stock || 0)) {
			showToast(`Stok ${products.get(id).name} tidak mencukupi`, 'error');
			return;
		}
		state.cart[id] = quantity;
		if (state.cart[id] <= 0) delete state.cart[id];
		saveState();
		renderCart();
		return;
	}

	const removeButton = event.target.closest('[data-remove]');
	if (removeButton) {
		delete state.cart[removeButton.dataset.remove];
		saveState();
		renderCart();
		return;
	}

	if (event.target.closest('[data-clear-cart]')) {
		state.cart = {};
		saveState();
		renderCart();
		showToast('Keranjang dikosongkan');
		return;
	}

	if (event.target.closest('[data-cart-sheet-open]')) {
		openCartSheet();
		return;
	}

	if (event.target.closest('[data-sheet-dismiss]')) {
		leaveCartSheet();
		return;
	}

	if (event.target.closest('[data-back]')) {
		showScreen(previousScreen === 'payment' ? 'cart' : previousScreen);
		return;
	}

	if (event.target.closest('[data-orders-back]')) {
		showOrderList();
		return;
	}

	const orderButton = event.target.closest('[data-order-open]');
	if (orderButton) {
		showOrderDetail(orderButton.dataset.orderOpen);
		return;
	}

	const historyButton = event.target.closest('[data-history-open]');
	if (historyButton) {
		openOrderId = historyButton.dataset.historyOpen;
		showScreen('orders');
		return;
	}

	const screenButton = event.target.closest('[data-screen]');
	if (screenButton) {
		const nextScreen = screenButton.dataset.screen;
		if ((nextScreen === 'payment' || nextScreen === 'name') && itemCount() === 0) {
			showToast('Tambahkan menu ke keranjang terlebih dahulu');
			showScreen('menu');
			return;
		}
		leaveCartSheet();
		showScreen(nextScreen);
	}
});

document.querySelectorAll('[data-filter]').forEach((button) => {
	button.addEventListener('click', () => {
		activeCategory = button.dataset.filter;
		document.querySelectorAll('[data-filter]').forEach((chip) => { chip.dataset.selected = String(chip === button); });
		filterMenu();
	});
});

function filterMenu() {
	const query = document.querySelector('#menuSearch').value.trim().toLocaleLowerCase('id');
	let visibleCount = 0;
	document.querySelectorAll('#screen-menu [data-product]').forEach((card) => {
		const matchesCategory = activeCategory === 'Semua' || card.dataset.category === activeCategory;
		const matchesSearch = card.dataset.search.includes(query);
		const visible = matchesCategory && matchesSearch;
		card.hidden = !visible;
		if (visible) visibleCount += 1;
	});
	document.querySelector('#emptySearch').hidden = visibleCount > 0;
	document.querySelector('[data-menu-label]').textContent = activeCategory === 'Semua' ? 'Semua menu' : activeCategory;
}

// Beranda menampilkan menu yang sama dengan halaman Menu; filter di sini
// mengubah kategori aktif dan melompat ke halaman Menu.
function filterHome() {
	let shown = 0;
	document.querySelectorAll('#homeProducts [data-product]').forEach((card) => {
		const visible = (activeHomeCategory === 'Semua' || card.dataset.category === activeHomeCategory) && shown < HOME_LIMIT;
		if (visible) shown += 1;
		card.hidden = !visible;
	});
	document.querySelector('#homeEmpty').hidden = shown > 0;
}

document.querySelectorAll('[data-home-filter]').forEach((button) => {
	button.addEventListener('click', () => {
		activeHomeCategory = button.dataset.homeFilter;
		document.querySelectorAll('[data-home-filter]').forEach((chip) => {
			chip.dataset.selected = String(chip === button);
		});
		filterHome();
	});
});

document.querySelector('[data-home-all]')?.addEventListener('click', () => {
	activeHomeCategory = 'Semua';
	document.querySelectorAll('[data-home-filter]').forEach((chip) => { chip.dataset.selected = 'false'; });
	filterHome();
});

document.querySelector('#menuSearch').addEventListener('input', filterMenu);
document.addEventListener('keydown', (event) => {
	if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
		event.preventDefault();
		showScreen('menu');
		document.querySelector('#menuSearch').focus();
	}
	if (event.key === 'Escape') {
		if (cartSheet && !cartSheet.hidden) {
			leaveCartSheet();
			return;
		}
		if (currentScreen !== 'home') showScreen('home');
	}
});

document.querySelectorAll('input[name="payment"]').forEach((radio) => {
	radio.addEventListener('change', () => {
		document.querySelectorAll('[data-payment-option]').forEach((option) => {
			const selected = option.contains(radio) && radio.checked;
			option.dataset.selected = String(selected);
			const mark = option.querySelector('[data-radio-mark]');
			mark.className = selected
				? 'ml-auto size-[17px] rounded-full border-[5px] border-forest'
				: 'ml-auto size-[17px] rounded-full border-[1.5px] border-[#d2d9d3]';
		});
	});
});

document.querySelector('#nameForm').addEventListener('submit', async (event) => {
	event.preventDefault();
	if (!event.currentTarget.reportValidity()) return;
	const customerName = document.querySelector('#customerName').value.trim();
	if (!customerName) return;

	const submitButton = event.currentTarget.querySelector('[data-submit]');
	submitButton.disabled = true;
	try {
		const response = await fetch('/orders', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				Accept: 'application/json',
				'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
			},
			body: JSON.stringify({
				customer_name: customerName,
				payment: document.querySelector('input[name="payment"]:checked').value,
				note: document.querySelector('#orderNote').value.trim(),
				items: cartEntries().map(({ product, quantity }) => ({
					product_id: Number(product.id),
					quantity,
				})),
			}),
		});
		const result = await response.json();
		if (!response.ok) {
			throw new Error(Object.values(result.errors || {})[0]?.[0] || 'Pesanan gagal dibuat. Silakan coba lagi.');
		}

		state.order = {
			number: result.order_number,
			publicId: result.public_id,
			customerName: result.customer_name ?? customerName,
			status: result.status,
			paymentStatus: result.payment_status,
			payment: result.payment,
			stage: result.stage,
			total: result.total,
		};
		rememberOrder(state.order);
		state.cart = {};
		document.querySelector('#orderNote').value = '';
		saveState();
		renderCart();
		renderOrder();
		renderWaiting();
		renderOrderList();
		openOrderId = state.order.publicId;
		showScreen('waiting', { remember: false });
		showToast('Pesanan dibuat. Menunggu verifikasi pembayaran kasir.');
	} catch (error) {
		showToast(error.message || 'Koneksi gagal. Pesanan belum tersimpan.', 'error');
	} finally {
		submitButton.disabled = false;
	}
});

document.addEventListener('change', (event) => {
	const input = event.target.closest('[data-proof-input]');
	if (input) input.form.querySelector('[data-proof-submit]').disabled = input.files.length === 0;
});

document.addEventListener('submit', async (event) => {
	const form = event.target.closest('[data-proof-form]');
	if (!form || !state.order) return;
	event.preventDefault();

	const input = form.querySelector('[data-proof-input]');
	const submit = form.querySelector('[data-proof-submit]');
	if (!input.files.length) {
		showToast('Pilih berkas bukti pembayaran dulu.', 'error');
		return;
	}

	submit.disabled = true;
	submit.textContent = 'Mengunggah...';
	try {
		const response = await fetch(form.action, {
			method: 'POST',
			headers: {
				Accept: 'application/json',
				'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
			},
			body: new FormData(form),
		});
		const result = await response.json().catch(() => ({}));
		if (!response.ok) {
			throw new Error(result.message || Object.values(result.errors || {})[0]?.[0] || 'Bukti gagal diunggah.');
		}

		state.order.proofUrl = result.payment_proof_url;
		rememberOrder(state.order);
		input.value = '';
		renderOrder();
		renderWaiting();
		renderHistory();
		showToast('Bukti pembayaran terkirim. Menunggu pemeriksaan kasir.');
	} catch (error) {
		showToast(error.message || 'Koneksi gagal. Bukti belum terkirim.', 'error');
	} finally {
		submit.disabled = input.files.length === 0;
		submit.textContent = 'Unggah bukti';
	}
});

document.querySelector('#refreshOrderStatus').addEventListener('click', () => refreshOrderStatus());
document.querySelector('#waitingRefresh').addEventListener('click', async (event) => {
	const button = event.currentTarget;
	button.disabled = true;
	await refreshOrderStatus();
	button.disabled = false;
});

window.addEventListener('resize', mountCartSummary);

renderCart();
renderOrder();
renderWaiting();
renderOrderList();
filterHome();
mountCartSummary();

if (orderUnpaid()) {
	showScreen('waiting', { remember: false });
} else {
	startPolling();
}
