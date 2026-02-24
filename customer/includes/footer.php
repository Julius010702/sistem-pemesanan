</div> <!-- End content-wrapper -->

    <!-- Footer -->
    <footer style="margin-left: var(--sidebar-width); padding: 30px; background: white; border-top: 1px solid #e0e0e0; margin-top: 50px;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-bottom: 30px;">
                <!-- About -->
                <div>
                    <h4 style="color: var(--dark); font-weight: 700; margin-bottom: 15px;">
                        <i class="fas fa-utensils" style="color: var(--primary);"></i> Restoran Nusantara
                    </h4>
                    <p style="color: #666; line-height: 1.6; margin-bottom: 15px;">
                        Menyajikan hidangan khas Nusantara dengan cita rasa autentik dan layanan terbaik.
                    </p>
                    <div style="display: flex; gap: 10px;">
                        <a href="#" style="width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" style="width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" style="width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" style="width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h5 style="color: var(--dark); font-weight: 700; margin-bottom: 15px;">Quick Links</h5>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 10px;">
                            <a href="index.php" style="color: #666; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fas fa-chevron-right" style="font-size: 0.8rem; color: var(--primary);"></i> Dashboard
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="menu.php" style="color: #666; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fas fa-chevron-right" style="font-size: 0.8rem; color: var(--primary);"></i> Menu
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="orders.php" style="color: #666; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fas fa-chevron-right" style="font-size: 0.8rem; color: var(--primary);"></i> Pesanan Saya
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="profile.php" style="color: #666; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fas fa-chevron-right" style="font-size: 0.8rem; color: var(--primary);"></i> Profil
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h5 style="color: var(--dark); font-weight: 700; margin-bottom: 15px;">Hubungi Kami</h5>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 10px; color: #666;">
                            <i class="fas fa-map-marker-alt" style="color: var(--primary); width: 20px;"></i>
                            Jl. Raya Nusantara No. 123, Kupang
                        </li>
                        <li style="margin-bottom: 10px; color: #666;">
                            <i class="fas fa-phone" style="color: var(--primary); width: 20px;"></i>
                            +62 812-3456-7890
                        </li>
                        <li style="margin-bottom: 10px; color: #666;">
                            <i class="fas fa-envelope" style="color: var(--primary); width: 20px;"></i>
                            info@restoranusantara.com
                        </li>
                        <li style="margin-bottom: 10px; color: #666;">
                            <i class="fas fa-clock" style="color: var(--primary); width: 20px;"></i>
                            Senin - Minggu: 08.00 - 22.00
                        </li>
                    </ul>
                </div>

                <!-- Newsletter -->
                <div>
                    <h5 style="color: var(--dark); font-weight: 700; margin-bottom: 15px;">Newsletter</h5>
                    <p style="color: #666; line-height: 1.6; margin-bottom: 15px;">
                        Dapatkan promo dan info terbaru langsung ke email Anda!
                    </p>
                    <form style="display: flex; gap: 10px;">
                        <input type="email" placeholder="Email Anda" style="flex: 1; padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 10px; outline: none;">
                        <button type="submit" style="background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; transition: all 0.3s ease;">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Copyright -->
            <div style="padding-top: 20px; border-top: 1px solid #e0e0e0; text-align: center; color: #666;">
                <p style="margin: 0;">
                    &copy; <?= date('Y') ?> Restoran Nusantara. All rights reserved. 
                    <span style="color: var(--primary);">❤️</span> Made with love
                </p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Scripts -->
    <script>
        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.classList.contains('alert-dismissible')) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);

        // Confirm before delete
        document.querySelectorAll('[data-confirm]').forEach(element => {
            element.addEventListener('click', function(e) {
                if (!confirm(this.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        });

        // Format currency inputs
        document.querySelectorAll('.currency-input').forEach(input => {
            input.addEventListener('input', function(e) {
                let value = this.value.replace(/[^0-9]/g, '');
                this.value = formatRupiah(value);
            });
        });

        function formatRupiah(angka) {
            let number_string = angka.toString().replace(/[^,\d]/g, '');
            let split = number_string.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }

            return rupiah;
        }

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Loading state for forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('[type="submit"]');
                if (submitBtn && !submitBtn.hasAttribute('data-no-loading')) {
                    submitBtn.disabled = true;
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    
                    // Re-enable after 10 seconds (fallback)
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }, 10000);
                }
            });
        });
    </script>

    <style>
        @media (max-width: 992px) {
            footer {
                margin-left: 0 !important;
            }
        }
    </style>
</body>
</html>