<footer class="site-footer">
  <div class="footer-top">
    <div class="footer-brand">
      <div class="footer-logo"><img src="{{ asset('assets/img/logo.png') }}" alt="AQWA Gym & Fitness Center" width="760" height="391" loading="lazy"></div>
      <p class="footer-tagline">Gym &amp; fitness center di Ujung Berung, Bandung. Laki &amp; perempuan dipisah, dengan akses coach langsung.</p>
      <div class="footer-social">
        <a href="{{ config('aqwa.instagram') }}" target="_blank" rel="noopener" aria-label="Instagram AQWA">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
          @aqwagymuber
        </a>
        <a href="https://wa.me/{{ config('aqwa.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp AQWA">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.5-5.8c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.1-.2 0-.4.1-.5l.6-.7c.1-.2.1-.3 0-.5l-.7-1.6c-.1-.3-.3-.3-.5-.3h-.5c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.2 3.8 2.1.8 2.5.7 3 .6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.2-.2-.2-.4-.3z"/></svg>
          {{ config('aqwa.whatsapp_display') }}
        </a>
      </div>
    </div>

    <div class="footer-col">
      <h4>Navigasi</h4>
      <ul>
        <li><a href="{{ url('/') }}#jam-operasional">Jam Buka</a></li>
        <li><a href="{{ url('/') }}#fasilitas">Fasilitas</a></li>
        <li><a href="{{ url('/') }}#jadwal">Jadwal</a></li>
        <li><a href="{{ url('/') }}#harga">Harga</a></li>
        <li><a href="{{ url('/') }}#program">Program</a></li>
        <li><a href="{{ url('/') }}#faq">FAQ</a></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>Kunjungi</h4>
      <ul>
        <li>Jl. AH. Nasution No. 285</li>
        <li>Pasanggrahan, Ujung Berung</li>
        <li>Kota Bandung, Jawa Barat 40614</li>
        @php $footerHours = \App\Models\OperatingHour::active()->get(); @endphp
        @if ($footerHours->count())
          <li class="footer-hours">
            @foreach ($footerHours as $row)
              {{ $row->label }}: {!! $row->time_range_html !!}@if (! $loop->last)<br>@endif
            @endforeach
          </li>
        @endif
        <li class="footer-hours">Laki-laki: tanggal ganjil<br>Perempuan: tanggal genap</li>
      </ul>
    </div>
  </div>

  <div class="footer-bottom">
    <p>&copy; {{ date('Y') }} AQWA Gym &amp; Fitness Center by <a href="https://sportainmentrabbani.id" target="_blank" rel="noopener noreferrer" style="color: darkmagenta;">Sportainment Rabbani</a></p>
    <p class="footer-disclaimer">Foto interior berasal dari materi resmi AQWA</p>
  </div>
</footer>
