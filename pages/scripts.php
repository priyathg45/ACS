<script src="/../dist/libs/apexcharts/dist/apexcharts.min.js?v=<?php echo filemtime('/../dist/libs/apexcharts/dist/apexcharts.min.js'); ?>" defer></script>
<script src="/../dist/libs/jsvectormap/dist/jsvectormap.min.js?v=<?php echo filemtime('/../dist/libs/jsvectormap/dist/jsvectormap.min.js'); ?>" defer></script>
<script src="/../dist/libs/jsvectormap/dist/maps/world.js?v=<?php echo filemtime('/../dist/libs/jsvectormap/dist/maps/world.js'); ?>" defer></script>
<script src="/../dist/libs/jsvectormap/dist/maps/world-merc.js?v=<?php echo filemtime('/../dist/libs/jsvectormap/dist/maps/world-merc.js'); ?>" defer></script>

<script src="/../dist/js/tabler.min.js?v=<?php echo filemtime('/../dist/js/tabler.min.js'); ?>" defer></script>
<script src="/../dist/js/tabler-theme.esm.js?v=<?php echo filemtime('/../dist/js/tabler-theme.esm.js'); ?>" defer></script>
<script src="/../dist/js/demo.min.js?v=<?php echo filemtime('/../dist/js/demo.min.js'); ?>" defer></script>
<script src="/../dist/libs/list.js/dist/list.min.js?v=<?php echo filemtime('/../dist/libs/list.js/dist/list.min.js'); ?>" defer></script>
<script src="/../dist/libs/fslightbox/index.js?1748956460" defer></script>
<script src="/../node_modules/sweetalert2/dist/sweetalert2.all.min.js?v=<?php echo filemtime('/../node_modules/sweetalert2/dist/sweetalert2.all.min.js'); ?>"></script>
<script src="/../dist/js/demo-theme.min.js?1738096685"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var themeDefaults = {
            "theme-primary": "red", // Your desired default primary color
            "theme-base": "gray",
            "theme-font": "sans-serif",
            "theme-radius": "2",
        };

        function applyTheme(theme) {
            for (var key in themeDefaults) {
                var value = theme[key] || themeDefaults[key];
                document.documentElement.setAttribute("data-bs-" + key, value);
            }
        }

        // Apply the theme on page load
        applyTheme(themeDefaults);
    });
</script>