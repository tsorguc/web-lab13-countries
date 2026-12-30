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
    renderMessage('Please enter a country name or 2-letter code.', true);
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

      const yearLabel = res.year ? ' (' + res.year + ')' : '';
      const $result = $('#result').empty();

      list.forEach(function (c) {
        const $card = $('<div class="card card-body">');
        const $header = $('<div class="mb-3">').append(
          $('<h2 class="h5 mb-0">').append(
            document.createTextNode(c.name + ' '),
            $('<span class="badge text-bg-secondary">').text(c.code)
          ),
          $('<div class="text-muted small">').text(c.officialName)
        );

        const bordersText = Array.isArray(c.borders) && c.borders.length > 0
          ? c.borders.join(', ')
          : 'None listed';

        const $details = $('<dl class="row mb-3 small">').append(
          $('<dt class="col-sm-4">').text('Region'),
          $('<dd class="col-sm-8">').text(c.region),
          $('<dt class="col-sm-4">').text('Borders'),
          $('<dd class="col-sm-8">').text(bordersText),
          $('<dt class="col-sm-4">').text('Public holidays' + yearLabel),
          $('<dd class="col-sm-8 mb-0">').text(String(c.holidayCount))
        );

        $card.append($header, $details);

        if (Array.isArray(c.holidays) && c.holidays.length > 0) {
          const $holidayList = $('<ul class="list-group list-group-flush small border-top pt-2 mb-0">');
          c.holidays.forEach(function (h) {
            $holidayList.append(
              $('<li class="list-group-item px-0 py-1 d-flex justify-content-between gap-2">').append(
                $('<span>').text(h.name),
                $('<span class="text-muted text-nowrap">').text(h.date)
              )
            );
          });
          $card.append($holidayList);
        }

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
