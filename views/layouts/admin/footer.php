</main>

<script>
    function openDrawer() {
        document.getElementById('adminDrawer')?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeDrawer() {
        document.getElementById('adminDrawer')?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
</script>
</body>
</html>
