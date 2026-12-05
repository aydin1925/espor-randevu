<x-layouts::auth :title="__('Aydınlatma metni')">
    <div class="flex flex-col gap-6">

        <div>
            <flux:heading size="xl">Kişisel Verilerin Korunması Aydınlatma Metni</flux:heading>
            <flux:text class="mt-1">Sürüm {{ config('espor.kvkk_version') }}</flux:text>
        </div>

        <flux:callout variant="warning" icon="exclamation-triangle"
            heading="Bu metin taslaktır">
            Nihai aydınlatma metni üniversitenin KVKK biriminden alınacak ve bu sayfa
            onunla değiştirilecektir. Aşağıdaki başlıklar, sistemin fiilen hangi
            verileri neden işlediğini gösterir; birime verilecek bilgi budur.
        </flux:callout>

        <div class="flex flex-col gap-5 text-sm leading-relaxed">

            <section>
                <flux:heading size="lg">Hangi veriler işleniyor</flux:heading>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Ad soyad, üniversite e-posta adresi, öğrenci numarası, bölüm, telefon</li>
                    <li>Randevu kayıtları: tarih, saat, kullanılan cihaz, talep notu</li>
                    <li>Grup randevusunda yanınızdaki kişilerin ad soyad, bölüm, öğrenci numarası ve telefonu</li>
                    <li>Sistem hareket kayıtları: işlem türü, zamanı, IP adresi, tarayıcı bilgisi</li>
                    <li>Varsa geri bildirim puan ve yorumlarınız</li>
                </ul>
            </section>

            <section>
                <flux:heading size="lg">Hangi amaçla</flux:heading>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Randevu taleplerinin alınması, değerlendirilmesi ve kayda geçirilmesi</li>
                    <li>Merkez kaynaklarının adil paylaştırılması ve kötüye kullanımın önlenmesi</li>
                    <li>Cihaz arızası, kayıp eşya gibi durumlarda ilgili kişiye ulaşılması</li>
                    <li>Merkezin kullanım istatistiklerinin çıkarılması ve dönemsel raporlanması</li>
                    <li>Gerektiğinde üniversitenin ilgili birimlerine hesap verilebilmesi</li>
                </ul>
            </section>

            <section>
                <flux:heading size="lg">Kimlerle paylaşılıyor</flux:heading>
                <p class="mt-2">
                    Veriler üçüncü kişilerle paylaşılmaz. Yalnızca merkezin yetkili
                    yöneticileri ve talep hâlinde üniversitenin ilgili birimleri erişebilir.
                </p>
            </section>

            <section>
                <flux:heading size="lg">Ne kadar süre saklanıyor</flux:heading>
                <p class="mt-2">
                    Randevu ve hareket kayıtları, raporlama ve hesap verebilirlik amacıyla
                    saklanır. Saklama süresi üniversitenin belirleyeceği politikaya göre
                    kesinleşecektir.
                </p>
            </section>

            <section>
                <flux:heading size="lg">Haklarınız</flux:heading>
                <p class="mt-2">
                    Verilerinize erişme, düzeltilmesini veya silinmesini isteme hakkınız
                    vardır. Hesabınızı sildiğinizde randevu geçmişiniz ve hareket kayıtları
                    istatistiksel bütünlük için anonimleştirilerek saklanır.
                </p>
            </section>

        </div>

        <flux:button :href="url()->previous()" variant="ghost" class="self-start">Geri dön</flux:button>

        {{-- Aydinlatma metninin altinda iletisim bilgisi olmasi KVKK'nin
             kendi geregi: metni okuyan kisi haklarini kime karsi
             kullanacagini bilmeli. Degerler panelden giriliyor. --}}
        <x-contact-footer />
    </div>
</x-layouts::auth>
