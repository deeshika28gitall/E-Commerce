<script>
    document.querySelectorAll('[data-slug-source]').forEach((source) => {
        const target = document.querySelector(source.dataset.slugSource);

        if (!target) {
            return;
        }

        let edited = target.value.trim() !== '';
        target.addEventListener('input', () => {
            edited = true;
        });

        source.addEventListener('input', () => {
            if (edited) {
                return;
            }

            target.value = source.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
    });
</script>
