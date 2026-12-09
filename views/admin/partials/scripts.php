<!-- Toast thông báo giả lập thao tác thành công -->
<div id="toastNotice" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 hidden bg-brownie text-cream px-4 py-2.5 rounded-xl shadow-lg text-sm font-semibold flex items-center gap-2 border border-caramel/40">
    <i class="fa-solid fa-circle-check text-caramel"></i>
    <span id="toastMessage">Thao tác thành công!</span>
</div>

<script>
    // Mở / Đóng Menu trượt
    function openDrawer() {
        document.getElementById('adminDrawer')?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeDrawer() {
        document.getElementById('adminDrawer')?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    // Mở / Đóng Popup Modal Thêm - Sửa
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    // Hiện thông báo nhỏ khi bấm Lưu / Xóa (phục vụ test giao diện Frontend)
    let toastTimer;
    function showToast(msg) {
        const toast = document.getElementById('toastNotice');
        const text = document.getElementById('toastMessage');
        if (!toast || !text) return;

        text.textContent = msg;
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.add('hidden');
        }, 2400);
    }
</script>
</body>
</html>
