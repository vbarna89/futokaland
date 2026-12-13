const foglalasUrlap = document.querySelector('.booking-form');

if (foglalasUrlap) {
    const kezdes = foglalasUrlap.querySelector('[name="kezdo_datum"]');
    const vege = foglalasUrlap.querySelector('[name="zaro_datum"]');

    function datumokEllenorzese() {
        vege.min = kezdes.value || kezdes.min;
        vege.setCustomValidity(vege.value && kezdes.value && vege.value < kezdes.value
            ? 'A záró dátum nem lehet korábban, mint a kezdő dátum.'
            : '');
    }

    kezdes.addEventListener('change', datumokEllenorzese);
    vege.addEventListener('change', datumokEllenorzese);
    datumokEllenorzese();
}
