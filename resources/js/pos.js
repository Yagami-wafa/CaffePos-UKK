/**
 * Kasir: ketuk kartu menu bergambar untuk menambah jumlah, bukan mengetik
 * angka di daftar teks.
 */
const form = document.querySelector('[data-pos-form]');

if (form) {
	const totalLabel = form.querySelector('[data-pos-total]');

	const readQuantity = (id) => Number(form.querySelector(`[data-pos-input="${id}"]`)?.value || 0);

	const renderTotal = () => {
		let total = 0;
		form.querySelectorAll('[data-pos-card]').forEach((card) => {
			const quantity = readQuantity(card.dataset.productId);
			total += quantity;
			card.querySelector('[data-pos-count]').hidden = quantity === 0;
			card.querySelector('[data-pos-count]').textContent = quantity;
		});
		totalLabel.textContent = total;
	};

	form.addEventListener('click', (event) => {
		const card = event.target.closest('[data-pos-card]');
		if (!card) return;

		const id = card.dataset.productId;
		const input = form.querySelector(`[data-pos-input="${id}"]`);
		// Klik = tambah; Shift+klik = kurangi, supaya koreksi tidak butuh mouse kanan.
		const step = event.shiftKey ? -1 : 1;
		input.value = Math.max(0, Number(input.value) + step);
		renderTotal();
	});

	form.addEventListener('contextmenu', (event) => {
		const card = event.target.closest('[data-pos-card]');
		if (!card) return;
		event.preventDefault();
		const input = form.querySelector(`[data-pos-input="${card.dataset.productId}"]`);
		input.value = Math.max(0, Number(input.value) - 1);
		renderTotal();
	});

	renderTotal();
}