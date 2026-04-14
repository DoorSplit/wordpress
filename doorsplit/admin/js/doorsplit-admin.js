(function ($) {
  'use strict';

  var DS = window.doorsplitAdmin || {};

  /* ── Helpers ─────────────────────────────────────────────── */

  function api(method, path, body) {
    var data = {
      action: 'doorsplit_api',
      nonce: DS.nonce,
      method: method,
      path: path,
    };
    if (body) {
      data.body = JSON.stringify(body);
    }
    return $.post(DS.ajaxUrl, data);
  }

  function showNotice(panel, msg, type) {
    var el = $(
      '<div class="doorsplit-notice doorsplit-notice--' +
        type +
        '">' +
        escHtml(msg) +
        '</div>'
    );
    panel.prepend(el);
    setTimeout(function () {
      el.fadeOut(300, function () {
        el.remove();
      });
    }, 4000);
  }

  function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
  }

  function formatDate(iso) {
    if (!iso) return '—';
    var d = new Date(iso);
    return d.toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    });
  }

  function formatDateTime(iso) {
    if (!iso) return '—';
    var d = new Date(iso);
    return d.toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function toLocalInput(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    var pad = function (n) {
      return n < 10 ? '0' + n : '' + n;
    };
    return (
      d.getFullYear() +
      '-' +
      pad(d.getMonth() + 1) +
      '-' +
      pad(d.getDate()) +
      'T' +
      pad(d.getHours()) +
      ':' +
      pad(d.getMinutes())
    );
  }

  /* ── Cache ───────────────────────────────────────────────── */

  var orgsCache = [];

  /* ── Tabs ────────────────────────────────────────────────── */

  $(document).on('click', '.doorsplit-tab', function () {
    var tab = $(this).data('tab');
    $('.doorsplit-tab').removeClass('active').attr('aria-selected', 'false');
    $(this).addClass('active').attr('aria-selected', 'true');
    $('.doorsplit-panel').removeClass('active');
    $('#doorsplit-panel-' + tab).addClass('active');
  });

  /* ── Disconnect ──────────────────────────────────────────── */

  $(document).on('click', '#doorsplit-disconnect-btn', function () {
    if (!confirm('Disconnect your DoorSplit account?')) return;
    $.post(
      DS.ajaxUrl,
      { action: 'doorsplit_disconnect', nonce: DS.nonce },
      function () {
        location.reload();
      }
    );
  });

  /* ── Copy shortcode ──────────────────────────────────────── */

  $(document).on('click', '.doorsplit-copy-btn', function () {
    var target = $('#' + $(this).data('target'));
    var text = target.text();
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text);
    } else {
      var ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
    }
    var btn = $(this);
    btn.text('Copied!');
    setTimeout(function () {
      btn.text('Copy');
    }, 1500);
  });

  /* ================================================================
   * ORGANIZATIONS
   * ================================================================ */

  function loadOrgs() {
    var list = $('#doorsplit-org-list');
    list.html('<p class="doorsplit-loading">Loading…</p>');
    api('GET', '/organizations').done(function (res) {
      var items = (res.data && res.data.items) || res.data || [];
      if (!Array.isArray(items)) items = [];
      orgsCache = items;
      renderOrgList(items);
      populateOrgSelects(items);
    }).fail(function () {
      list.html('<p class="doorsplit-empty">Could not load organizations.</p>');
    });
  }

  function renderOrgList(items) {
    var list = $('#doorsplit-org-list');
    if (!items.length) {
      list.html(
        '<p class="doorsplit-empty">No organizations yet. Create one to get started.</p>'
      );
      return;
    }
    var html = '';
    items.forEach(function (org) {
      html +=
        '<div class="doorsplit-list-item" data-org-id="' +
        escHtml(org.org_id) +
        '">' +
        '<div class="doorsplit-list-item__info">' +
        '<p class="doorsplit-list-item__title">' +
        escHtml(org.name) +
        ' <span class="doorsplit-badge doorsplit-badge--' +
        escHtml(org.type || 'other') +
        '">' +
        escHtml(org.type || 'other') +
        '</span></p>' +
        '<p class="doorsplit-list-item__meta">' +
        escHtml(org.slug || '') +
        (org.website ? ' · ' + escHtml(org.website) : '') +
        '</p>' +
        '</div>' +
        '<div class="doorsplit-list-item__actions">' +
        '<button class="button doorsplit-org-edit" data-org-id="' +
        escHtml(org.org_id) +
        '">Edit</button>' +
        '</div>' +
        '</div>';
    });
    list.html(html);
  }

  function populateOrgSelects(items) {
    var eventOrgFilter = $('#doorsplit-event-org-filter');
    var eventOrgField = $('#event-org');
    var embedOrgSelect = $('#embed-org-select');

    eventOrgFilter.find('option:not(:first)').remove();
    eventOrgField.empty();
    embedOrgSelect.empty();

    embedOrgSelect.append('<option value="">— Select —</option>');
    items.forEach(function (org) {
      var opt =
        '<option value="' +
        escHtml(org.org_id) +
        '">' +
        escHtml(org.name) +
        '</option>';
      eventOrgFilter.append(opt);
      eventOrgField.append(opt);
      embedOrgSelect.append(opt);
    });
  }

  // Create button
  $(document).on('click', '#doorsplit-org-create-btn', function () {
    $('#doorsplit-org-form')[0].reset();
    $('[name="org_id"]').val('');
    $('#doorsplit-org-form-title').text('New Organization');
    $('#doorsplit-org-form-card').removeClass('hidden');
  });

  // Cancel
  $(document).on('click', '#doorsplit-org-cancel', function () {
    $('#doorsplit-org-form-card').addClass('hidden');
  });

  // Edit
  $(document).on('click', '.doorsplit-org-edit', function () {
    var orgId = $(this).data('org-id');
    var org = orgsCache.find(function (o) {
      return o.org_id === orgId;
    });
    if (!org) return;
    $('[name="org_id"]').val(org.org_id);
    $('#org-name').val(org.name);
    $('#org-type').val(org.type);
    $('#org-description').val(org.description || '');
    $('#org-website').val(org.website || '');
    $('#doorsplit-org-form-title').text('Edit Organization');
    $('#doorsplit-org-form-card').removeClass('hidden');
  });

  // Save
  $(document).on('submit', '#doorsplit-org-form', function (e) {
    e.preventDefault();
    var orgId = $('[name="org_id"]').val();
    var payload = {
      name: $('#org-name').val(),
      type: $('#org-type').val(),
      description: $('#org-description').val(),
      website: $('#org-website').val(),
    };
    var panel = $('#doorsplit-panel-organizations');
    var method = orgId ? 'PUT' : 'POST';
    var path = orgId ? '/organizations/' + orgId : '/organizations';

    api(method, path, payload)
      .done(function () {
        $('#doorsplit-org-form-card').addClass('hidden');
        showNotice(panel, 'Organization saved.', 'success');
        loadOrgs();
      })
      .fail(function (xhr) {
        var msg =
          (xhr.responseJSON && xhr.responseJSON.data) ||
          'Failed to save organization.';
        showNotice(panel, msg, 'error');
      });
  });

  /* ================================================================
   * EVENTS
   * ================================================================ */

  var eventsCache = [];

  function loadEvents(orgFilter) {
    var list = $('#doorsplit-event-list');
    list.html('<p class="doorsplit-loading">Loading…</p>');
    var query = orgFilter ? '?org_id=' + encodeURIComponent(orgFilter) : '';
    api('GET', '/events' + query).done(function (res) {
      var items = (res.data && res.data.items) || res.data || [];
      if (!Array.isArray(items)) items = [];
      eventsCache = items;
      renderEventList(items);
      populateEmbedEventSelect(items);
    }).fail(function () {
      list.html('<p class="doorsplit-empty">Could not load events.</p>');
    });
  }

  function renderEventList(items) {
    var list = $('#doorsplit-event-list');
    if (!items.length) {
      list.html('<p class="doorsplit-empty">No events found.</p>');
      return;
    }
    var html = '';
    items.forEach(function (ev) {
      var statusBadge = ev.status
        ? ' <span class="doorsplit-badge doorsplit-badge--' +
          escHtml(ev.status) +
          '">' +
          escHtml(ev.status) +
          '</span>'
        : '';
      var soldInfo =
        ev.tickets_sold !== undefined
          ? ' · ' + ev.tickets_sold + ' sold'
          : '';
      html +=
        '<div class="doorsplit-list-item" data-event-id="' +
        escHtml(ev.event_id) +
        '">' +
        '<div class="doorsplit-list-item__info">' +
        '<p class="doorsplit-list-item__title">' +
        escHtml(ev.name) +
        statusBadge +
        '</p>' +
        '<p class="doorsplit-list-item__meta">' +
        escHtml(ev.venue || '') +
        ' · ' +
        formatDateTime(ev.event_date) +
        ' · $' +
        escHtml(ev.price || '0') +
        soldInfo +
        '</p>' +
        '</div>' +
        '<div class="doorsplit-list-item__actions">' +
        '<button class="button doorsplit-event-edit" data-event-id="' +
        escHtml(ev.event_id) +
        '">Edit</button>' +
        '<button class="button button-link-delete doorsplit-event-delete" data-event-id="' +
        escHtml(ev.event_id) +
        '">Delete</button>' +
        '</div>' +
        '</div>';
    });
    list.html(html);
  }

  function populateEmbedEventSelect(items) {
    var sel = $('#embed-event-select');
    sel.empty().append('<option value="">— Select —</option>');
    items.forEach(function (ev) {
      sel.append(
        '<option value="' +
          escHtml(ev.event_id) +
          '">' +
          escHtml(ev.name) +
          ' (' +
          formatDate(ev.event_date) +
          ')</option>'
      );
    });
  }

  // Org filter change
  $(document).on('change', '#doorsplit-event-org-filter', function () {
    loadEvents($(this).val());
  });

  // Create button
  $(document).on('click', '#doorsplit-event-create-btn', function () {
    $('#doorsplit-event-form')[0].reset();
    $('[name="event_id"]').val('');
    $('#event-currency').val('USD');
    $('#event-status').val('draft');
    $('#doorsplit-event-form-title').text('New Event');
    $('#doorsplit-event-form-card').removeClass('hidden');
  });

  // Cancel
  $(document).on('click', '#doorsplit-event-cancel', function () {
    $('#doorsplit-event-form-card').addClass('hidden');
  });

  // Edit
  $(document).on('click', '.doorsplit-event-edit', function () {
    var eventId = $(this).data('event-id');
    var ev = eventsCache.find(function (e) {
      return e.event_id === eventId;
    });
    if (!ev) return;
    $('[name="event_id"]').val(ev.event_id);
    $('#event-org').val(ev.org_id);
    $('#event-name').val(ev.name);
    $('#event-description').val(ev.description || '');
    $('#event-venue').val(ev.venue);
    $('#event-venue-address').val(ev.venue_address || '');
    $('#event-date').val(toLocalInput(ev.event_date));
    $('#event-door-time').val(ev.door_time || '');
    $('#event-start-time').val(ev.start_time || '');
    $('#event-end-time').val(ev.end_time || '');
    $('#event-price').val(ev.price);
    $('#event-capacity').val(ev.capacity || '');
    $('#event-currency').val(ev.currency || 'USD');
    $('#event-status').val(ev.status || 'draft');
    $('#event-tier1-price').val(ev.tier1_price || '');
    $('#event-tier1-end').val(toLocalInput(ev.tier1_end_date));
    $('#event-tier2-price').val(ev.tier2_price || '');
    $('#event-tier2-end').val(toLocalInput(ev.tier2_end_date));
    $('#doorsplit-event-form-title').text('Edit Event');
    $('#doorsplit-event-form-card').removeClass('hidden');
  });

  // Delete
  $(document).on('click', '.doorsplit-event-delete', function () {
    if (!confirm('Delete this event? This cannot be undone.')) return;
    var eventId = $(this).data('event-id');
    var panel = $('#doorsplit-panel-events');
    api('DELETE', '/events/' + eventId)
      .done(function () {
        showNotice(panel, 'Event deleted.', 'success');
        loadEvents($('#doorsplit-event-org-filter').val());
      })
      .fail(function (xhr) {
        var msg =
          (xhr.responseJSON && xhr.responseJSON.data) ||
          'Failed to delete event.';
        showNotice(panel, msg, 'error');
      });
  });

  // Save
  $(document).on('submit', '#doorsplit-event-form', function (e) {
    e.preventDefault();
    var eventId = $('[name="event_id"]').val();
    var panel = $('#doorsplit-panel-events');

    var payload = {
      name: $('#event-name').val(),
      org_id: $('#event-org').val(),
      description: $('#event-description').val(),
      venue: $('#event-venue').val(),
      venue_address: $('#event-venue-address').val(),
      event_date: $('#event-date').val()
        ? new Date($('#event-date').val()).toISOString()
        : '',
      door_time: $('#event-door-time').val(),
      start_time: $('#event-start-time').val(),
      end_time: $('#event-end-time').val(),
      price: parseFloat($('#event-price').val()) || 0,
      currency: $('#event-currency').val() || 'USD',
    };

    var capacity = $('#event-capacity').val();
    if (capacity) payload.capacity = parseInt(capacity, 10);

    if (eventId) {
      payload.status = $('#event-status').val();
    }

    var t1p = $('#event-tier1-price').val();
    if (t1p) {
      payload.tier1_price = parseFloat(t1p);
      var t1e = $('#event-tier1-end').val();
      if (t1e) payload.tier1_end_date = new Date(t1e).toISOString();
    }
    var t2p = $('#event-tier2-price').val();
    if (t2p) {
      payload.tier2_price = parseFloat(t2p);
      var t2e = $('#event-tier2-end').val();
      if (t2e) payload.tier2_end_date = new Date(t2e).toISOString();
    }

    var method = eventId ? 'PUT' : 'POST';
    var path = eventId ? '/events/' + eventId : '/events';

    api(method, path, payload)
      .done(function () {
        $('#doorsplit-event-form-card').addClass('hidden');
        showNotice(panel, 'Event saved.', 'success');
        loadEvents($('#doorsplit-event-org-filter').val());
      })
      .fail(function (xhr) {
        var msg =
          (xhr.responseJSON && xhr.responseJSON.data) ||
          'Failed to save event.';
        showNotice(panel, msg, 'error');
      });
  });

  /* ================================================================
   * EMBED HELPERS
   * ================================================================ */

  $(document).on('change', '#embed-org-select', function () {
    var val = $(this).val();
    $('#embed-org-shortcode').text(
      val ? '[doorsplit_events org_id="' + val + '"]' : '[doorsplit_events org_id=""]'
    );
  });

  $(document).on('change', '#embed-event-select', function () {
    var val = $(this).val();
    $('#embed-event-shortcode').text(
      val
        ? '[doorsplit_events event_id="' + val + '"]'
        : '[doorsplit_events event_id=""]'
    );
  });

  /* ================================================================
   * ACCOUNT
   * ================================================================ */

  function loadAccount() {
    api('GET', '/users/me')
      .done(function (res) {
        var u = res.data || {};
        var html =
          '<div class="doorsplit-account-row"><strong>Email:</strong> ' +
          escHtml(u.email || '—') +
          '</div>' +
          '<div class="doorsplit-account-row"><strong>Name:</strong> ' +
          escHtml((u.first_name || '') + ' ' + (u.last_name || '')) +
          '</div>' +
          '<div class="doorsplit-account-row"><strong>User ID:</strong> ' +
          escHtml(u.user_id || '—') +
          '</div>';
        $('#doorsplit-account-info').html(html);
      })
      .fail(function () {
        $('#doorsplit-account-info').html(
          '<p class="doorsplit-empty">Could not load account info. Your session may have expired — try disconnecting and signing in again.</p>'
        );
      });
  }

  /* ================================================================
   * INIT
   * ================================================================ */

  $(function () {
    if (!DS.isAuthenticated) return;
    loadOrgs();
    loadEvents();
    loadAccount();
  });
})(jQuery);
