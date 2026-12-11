<section class="faq reveal" id="faq" aria-label="Pertanyaan">
    <div class="faq-head">
      <p class="kicker">FAQ</p>
      <h2 class="section-heading">Pertanyaan yang sering ditanya</h2>
    </div>

    <div class="faq-list">
      @foreach ($faqs as $faq)
        <div class="faq-item">
          <h3 class="faq-h">
            <button type="button" class="faq-q" aria-expanded="false">
              {{ $faq->question }}<span class="plus" aria-hidden="true"></span>
            </button>
          </h3>
          <div class="faq-a"><div><p>{!! $faq->answer !!}</p></div></div>
        </div>
      @endforeach
    </div>
  </section>
