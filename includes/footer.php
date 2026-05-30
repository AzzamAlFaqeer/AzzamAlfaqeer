            </section>

            <footer class="app-footer">
                <div>
                    <i class="fas fa-car-side" style="opacity:0.4;margin-inline-end:8px"></i>
                    <strong>Car Detailing System</strong>
                    <span class="footer-separator">•</span>
                    <span>نظام متكامل لإدارة وتشغيل محلات خدمات السيارات</span>
                </div>
                <small>&copy; <?php echo date('Y'); ?> جميع الحقوق محفوظة</small>
            </footer>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/main.js"></script>

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav" aria-label="التنقل السريع">
        <a href="<?php echo $baseUrl; ?>/index.php" class="bottom-nav__item">
            <i class="fas fa-home"></i>
            <span>الرئيسية</span>
        </a>
        <?php if (has_permission('invoices')): ?>
        <a href="<?php echo $baseUrl; ?>/modules/invoices/pos.php" class="bottom-nav__item">
            <i class="fas fa-cash-register"></i>
            <span>نقطة البيع</span>
        </a>
        <?php endif; ?>
        <?php if (has_permission('customers')): ?>
        <a href="<?php echo $baseUrl; ?>/modules/customers/index.php" class="bottom-nav__item">
            <i class="fas fa-users"></i>
            <span>العملاء</span>
        </a>
        <?php endif; ?>
        <?php if (has_permission('reports')): ?>
        <a href="<?php echo $baseUrl; ?>/modules/reports/index.php" class="bottom-nav__item">
            <i class="fas fa-chart-column"></i>
            <span>التقارير</span>
        </a>
        <?php endif; ?>
        <a href="#" class="bottom-nav__item" onclick="toggleSidebar(); return false;">
            <i class="fas fa-bars"></i>
            <span>القائمة</span>
        </a>
    </nav>
</body>
</html>
