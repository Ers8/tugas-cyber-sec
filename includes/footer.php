    </main>

    <!-- FOOTER MINIMALIS -->
    <footer class="bg-white text-zinc-500 text-xs mt-auto border-t border-zinc-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                
                <!-- Info Aplikasi -->
                <div class="max-w-md">
                    <span class="text-zinc-900 font-semibold text-sm block mb-1">SecureStore</span>
                    <p class="leading-relaxed text-zinc-500 text-[11px]">
                        Aplikasi web e-commerce dengan arsitektur secure coding. Dibuat untuk memenuhi Tugas Project Mata Kuliah Cyber Security.
                    </p>
                    <p class="mt-2 text-[11px] text-zinc-400">&copy; <?= date('Y') ?> &bull; Individual Project</p>
                </div>

                <!-- Standar Pengamanan -->
                <div class="md:text-right">
                    <span class="font-semibold text-zinc-800 block mb-2 text-[11px] uppercase tracking-wider">Spesifikasi Keamanan</span>
                    <div class="flex flex-wrap md:justify-end gap-1.5 text-[10px]">
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">Bcrypt Hash</span>
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">Prepared Statements</span>
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">Anti-XSS Output</span>
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">IDOR Verification</span>
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">CSRF Token</span>
                        <span class="bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded border border-zinc-200">Rate Limiter</span>
                    </div>
                </div>

            </div>
        </div>
    </footer>

</body>
</html>
