    </main>

    <!-- FOOTER INFORMASI KEAMANAN & PENGUJIAN -->
    <footer class="bg-gray-900 text-gray-400 text-sm mt-12 border-t border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                
                <!-- Info Aplikasi -->
                <div>
                    <div class="flex items-center space-x-2 text-white font-bold text-base mb-3">
                        <span>🛡️</span>
                        <span>Secure E-Commerce</span>
                    </div>
                    <p class="text-xs text-gray-400 leading-relaxed">
                        Aplikasi web e-commerce sederhana dengan penerapan standar pengamanan siber: Bcrypt Password Hashing, Prepared Statements (Anti-SQLi), XSS Sanitization, Anti-IDOR, CSRF Token, dan Rate Limiting.
                    </p>
                </div>

                <!-- Akun Uji Coba Dosen -->
                <div class="bg-gray-800/60 p-4 rounded-xl border border-gray-700/60">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-300 mb-2">🔑 Akun Uji Coba (Testing):</h4>
                    <ul class="text-xs space-y-1 text-gray-300">
                        <li><span class="text-amber-400 font-semibold">Admin:</span> admin@ecommerce.test</li>
                        <li><span class="text-emerald-400 font-semibold">Customer 1:</span> customer@ecommerce.test</li>
                        <li><span class="text-sky-400 font-semibold">Customer 2 (IDOR):</span> budi@ecommerce.test</li>
                        <li class="pt-1 text-gray-400">Password semua akun: <code class="bg-gray-900 px-1 py-0.5 rounded text-white font-mono">Password123!</code></li>
                    </ul>
                </div>

                <!-- Standar Pengamanan -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-300 mb-2">🛡️ Status Proteksi:</h4>
                    <div class="flex flex-wrap gap-1.5 text-[11px]">
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">Bcrypt Hash</span>
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">Anti-SQLi (PDO)</span>
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">Anti-XSS (Escaped)</span>
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">Anti-IDOR Check</span>
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">CSRF Protected</span>
                        <span class="bg-emerald-950 text-emerald-300 px-2 py-0.5 rounded border border-emerald-800">Rate Limiter</span>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-3">Tugas Project Cyber Security &copy; <?= date('Y') ?></p>
                </div>

            </div>
        </div>
    </footer>

</body>
</html>
