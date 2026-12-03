<a class="wa-float" href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya mau tanya soal membership.') }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp AQWA">
  <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.5-5.8c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.1-.2 0-.4.1-.5l.6-.7c.1-.2.1-.3 0-.5l-.7-1.6c-.1-.3-.3-.3-.5-.3h-.5c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.2 3.8 2.1.8 2.5.7 3 .6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.2-.2-.2-.4-.3z"/></svg>
</a>

<div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-label="Pratinjau foto">
  <button class="lightbox-close" id="lightboxClose" aria-label="Tutup">&times;</button>
  <img id="lightboxImg" alt="Pratinjau foto">
  <p class="lightbox-cap" id="lightboxCap">Gambar Referensi</p>
</div>

<script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}"></script>
