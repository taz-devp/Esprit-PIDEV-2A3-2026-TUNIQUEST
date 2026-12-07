        </main>

        <footer class="bo-footer">&copy; <?= date('Y') ?> TuniQuest &mdash; Espace d'administration</footer>
    </div>
</div>

<script>
(function () {
    var shell = document.getElementById('boShell');
    var toggle = function () { shell.classList.toggle('bo-open'); };
    document.getElementById('boBurger').addEventListener('click', toggle);
    document.getElementById('boOverlay').addEventListener('click', toggle);
})();
</script>
<?php if (!empty($pageScript)): ?>
<script src="<?= BASE_URL ?>assets/js/<?= $pageScript ?>"></script>
<?php endif; ?>
</body>
</html>
