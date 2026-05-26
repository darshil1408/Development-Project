            </main>
            <!-- Dynamic Content Area ends -->
        </div>
    </div>
    
    <!-- Extra JavaScript Files -->
    <?php if (isset($extraJs)): ?>
        <?php foreach ($extraJs as $jsPath): ?>
            <script src="<?= htmlspecialchars($jsPath) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
