// The page only talks to OUR backend (api/...). The backend talks to the public API.
function renderMessage(text, isError) {
  const cls = isError ? 'text-danger mb-0' : 'mb-0';
  $('#result').empty().append(
    $('<div class="card card-body">').append($('<p>').addClass(cls).text(text))
  );
}

function showCountries() {
  const name = $.trim($('#country').val());
  if (!name) {
    renderMessage('Please enter a country name.', true);
    return;
  }

  renderMessage('Loading…', false);

  $.ajax({ url: 'api/countries.php', data: { name: name }, dataType: 'json' })
    .done(function (res) {
      const list = Array.isArray(res.countries) ? res.countries : [];
      if (list.length === 0) {
        renderMessage('No countries found.', true);
        return;
      }

      const $result = $('#result').empty();
      list.forEach(function (c) {
        const $card = $('<div class="card card-body">');
        const $header = $('<div class="d-flex align-items-center gap-3 mb-3">');

        if (c.flag) {
          $header.append(
            $('<img class="border rounded" width="64" height="42" style="object-fit: cover;">')
              .attr('src', c.flag)
              .attr('alt', c.flagAlt || ('Flag of ' + c.name))
          );
        }

        const $titleWrap = $('<div>');
        $titleWrap.append(
          $('<h2 class="h5 mb-0">').append(
            document.createTextNode(c.name + ' '),
            $('<span class="badge text-bg-secondary">').text(c.code)
          ),
          $('<div class="text-muted small">').text(c.officialName)
        );
        $header.append($titleWrap);

        const $details = $('<dl class="row mb-0 small">').append(
          $('<dt class="col-sm-4">').text('Capital'),
          $('<dd class="col-sm-8">').text(c.capital),
          $('<dt class="col-sm-4">').text('Region'),
          $('<dd class="col-sm-8">').text(c.region),
          $('<dt class="col-sm-4">').text('Population'),
          $('<dd class="col-sm-8 mb-0">').text(c.populationFormatted)
        );

        $card.append($header, $details);
        $result.append($card);
      });
    })
    .fail(function (xhr) {
      const msg = xhr.responseJSON && xhr.responseJSON.error
        ? xhr.responseJSON.error
        : 'The server did not answer.';
      renderMessage(msg, true);
    });
}

$(function () {
  $('#search-form').on('submit', function (e) {
    e.preventDefault();
    showCountries();
  });
  $.getJSON('api/health.php', function (h) { $('#version').text(h.commit); });
  showCountries();
});
