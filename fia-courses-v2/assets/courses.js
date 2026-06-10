/**
 * FIA Courses — frontend catalogue.
 *
 * Fetches published courses from the plugin's REST endpoint and renders a
 * filterable, sortable card grid. No frameworks, no build step.
 *
 * Filters: search, category (Type), delivery, stream, price range, duration,
 * sort. Dropdowns only render when the data has more than one option.
 */
(function () {
  "use strict";

  var ENDPOINT =
    (window.fiaCoursesConfig && window.fiaCoursesConfig.endpoint) ||
    "/wp-json/fia/v1/courses";

  /* ---- Helpers ---- */

  function escapeHtml(value) {
    var div = document.createElement("div");
    div.textContent = value == null ? "" : String(value);
    return div.innerHTML;
  }

  function uniqueSorted(courses, field) {
    var seen = {};
    var values = [];
    courses.forEach(function (course) {
      var value = (course[field] || "").trim();
      if (value && !seen[value.toLowerCase()]) {
        seen[value.toLowerCase()] = true;
        values.push(value);
      }
    });
    values.sort(function (a, b) {
      return a.localeCompare(b);
    });
    return values;
  }

  function costOf(course) {
    var amount = parseFloat(course.cost);
    return isNaN(amount) || amount <= 0 ? null : amount;
  }

  function formatDuration(hours) {
    if (!hours) return "";
    return hours === 1 ? "1 hour" : hours + " hours";
  }

  function formatCost(cost) {
    var amount = parseFloat(cost);
    if (isNaN(amount) || amount <= 0) return "";
    return "$" + amount.toLocaleString("en-AU");
  }

  function monogramFor(title) {
    var words = String(title || "")
      .split(/\s+/)
      .filter(function (word) {
        return /^[a-z0-9]/i.test(word);
      });
    var letters = words
      .slice(0, 3)
      .map(function (word) {
        return word.charAt(0);
      })
      .join("")
      .toUpperCase();
    return letters || "FIA";
  }

  /* ---- Range buckets (price, duration) ---- */

  var PRICE_BUCKETS = [
    { value: "under-500", label: "Under $500", test: function (n) { return n < 500; } },
    { value: "500-2000", label: "$500 – $2,000", test: function (n) { return n >= 500 && n <= 2000; } },
    { value: "over-2000", label: "Over $2,000", test: function (n) { return n > 2000; } },
  ];

  var DURATION_BUCKETS = [
    { value: "short", label: "Up to 8 hours", test: function (h) { return h <= 8; } },
    { value: "medium", label: "8 – 40 hours", test: function (h) { return h > 8 && h <= 40; } },
    { value: "long", label: "Over 40 hours", test: function (h) { return h > 40; } },
  ];

  function bucketKey(buckets, amount) {
    if (null == amount) return "";
    for (var i = 0; i < buckets.length; i++) {
      if (buckets[i].test(amount)) return buckets[i].value;
    }
    return "";
  }

  /** Returns only the buckets that actually occur in the data (in order). */
  function presentBuckets(buckets, courses, valueOf) {
    var present = {};
    courses.forEach(function (course) {
      var key = bucketKey(buckets, valueOf(course));
      if (key) present[key] = true;
    });
    return buckets.filter(function (bucket) {
      return present[bucket.value];
    });
  }

  /* ---- Rendering ---- */

  function renderSelect(attr, label, options) {
    var html =
      '<select class="fia-filter__select" ' + attr + ' aria-label="' + escapeHtml(label) + '">';
    html += '<option value="">' + escapeHtml(label) + ": All</option>";
    options.forEach(function (option) {
      var value = typeof option === "string" ? option : option.value;
      var text = typeof option === "string" ? option : option.label;
      html += '<option value="' + escapeHtml(value) + '">' + escapeHtml(text) + "</option>";
    });
    html += "</select>";
    return html;
  }

  /** Deterministic per-title hash so a course always gets the same tile colour. */
  function placeholderVariant(title) {
    var sum = 0;
    var text = String(title || "");
    for (var i = 0; i < text.length; i++) {
      sum += text.charCodeAt(i);
    }
    return sum % 2 === 0 ? "" : " fia-card__image--amber";
  }

  function renderCard(course) {
    var image = course.image
      ? '<img class="fia-card__image" src="' + escapeHtml(course.image) + '" alt="" loading="lazy">'
      : '<div class="fia-card__image fia-card__image--placeholder' + placeholderVariant(course.title) + '" aria-hidden="true">' +
        '<span class="fia-card__monogram">' + escapeHtml(monogramFor(course.title)) + "</span></div>";

    // Course type top-right, delivery mode top-left.
    var badges = "";
    if (course.category) {
      badges += '<span class="fia-card__badge">' + escapeHtml(course.category) + "</span>";
    }
    if (course.delivery) {
      badges +=
        '<span class="fia-card__badge fia-card__badge--left">' +
        escapeHtml(course.delivery) +
        "</span>";
    }

    var meta = [];
    if (course.code) {
      meta.push('<span class="fia-card__meta-item">' + escapeHtml(course.code) + "</span>");
    }
    var duration = formatDuration(course.duration_hours);
    if (duration) {
      meta.push('<span class="fia-card__meta-item">' + escapeHtml(duration) + "</span>");
    }
    // Admin-defined "Additional details" rows (v2 curated catalogue).
    if (course.details && course.details.length) {
      course.details.forEach(function (detail) {
        if (detail && detail.label && detail.value) {
          meta.push(
            '<span class="fia-card__meta-item">' +
              escapeHtml(detail.label) + ": " + escapeHtml(detail.value) +
              "</span>"
          );
        }
      });
    }

    var cost = formatCost(course.cost);
    var price = cost ? '<span class="fia-card__price">' + escapeHtml(cost) + "</span>" : "";
    var button = course.enrol_link
      ? '<a class="fia-card__button" href="' + escapeHtml(course.enrol_link) + '" target="_blank" rel="noopener noreferrer">View course</a>'
      : "";
    var footer =
      price || button
        ? '<div class="fia-card__footer">' + price + button + "</div>"
        : "";

    return (
      '<article class="fia-card">' +
      '<div class="fia-card__media">' + image + badges + "</div>" +
      '<div class="fia-card__body">' +
      '<h3 class="fia-card__title">' + escapeHtml(course.title) + "</h3>" +
      (course.stream ? '<p class="fia-card__stream">' + escapeHtml(course.stream) + "</p>" : "") +
      (course.description ? '<p class="fia-card__description">' + escapeHtml(course.description) + "</p>" : "") +
      (meta.length ? '<div class="fia-card__meta">' + meta.join("") + "</div>" : "") +
      "</div>" +
      footer +
      "</article>"
    );
  }

  /* ---- Catalogue ---- */

  function initCatalogue(root) {
    if (root.getAttribute("data-fia-init")) {
      return;
    }
    root.setAttribute("data-fia-init", "1");

    var enabledFilters = (root.getAttribute("data-filters") || "")
      .split(",")
      .map(function (f) {
        return f.trim();
      })
      .filter(Boolean);

    function has(filter) {
      return enabledFilters.indexOf(filter) !== -1;
    }

    root.innerHTML =
      '<div class="fia-courses__status" role="status">Loading courses…</div>';

    fetch(ENDPOINT)
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok) {
            throw new Error((data && data.error) || "Failed to load courses.");
          }
          return data;
        });
      })
      .then(function (data) {
        var courses = (data && data.courses) || [];
        if (!courses.length) {
          root.innerHTML =
            '<div class="fia-courses__status">No courses are available right now. Please check back soon.</div>';
          return;
        }
        build(courses);
      })
      .catch(function (error) {
        root.innerHTML =
          '<div class="fia-courses__status fia-courses__status--error">' +
          escapeHtml(error.message || "Could not load courses.") +
          "</div>";
      });

    function build(courses) {
      var priceOptions = presentBuckets(PRICE_BUCKETS, courses, costOf);
      var durationOptions = presentBuckets(DURATION_BUCKETS, courses, function (course) {
        return course.duration_hours || null;
      });

      var filtersHtml = "";
      if (has("search")) {
        filtersHtml +=
          '<input type="search" class="fia-filter__search" data-fia-search placeholder="Search by title, code…" aria-label="Search courses">';
      }
      if (has("category")) {
        var categories = uniqueSorted(courses, "category");
        if (categories.length > 1) {
          filtersHtml += renderSelect('data-fia-filter="category"', "Type", categories);
        }
      }
      if (has("delivery")) {
        var deliveries = uniqueSorted(courses, "delivery");
        if (deliveries.length > 1) {
          filtersHtml += renderSelect('data-fia-filter="delivery"', "Delivery", deliveries);
        }
      }
      if (has("stream")) {
        var streams = uniqueSorted(courses, "stream");
        if (streams.length > 1) {
          filtersHtml += renderSelect('data-fia-filter="stream"', "Stream", streams);
        }
      }
      if (has("price") && priceOptions.length > 1) {
        filtersHtml += renderSelect("data-fia-price", "Price", priceOptions);
      }
      if (has("duration") && durationOptions.length > 1) {
        filtersHtml += renderSelect("data-fia-duration", "Duration", durationOptions);
      }
      if (has("sort")) {
        filtersHtml += renderSelect("data-fia-sort", "Sort", [
          { value: "price-asc", label: "Price: low to high" },
          { value: "price-desc", label: "Price: high to low" },
          { value: "title", label: "Title: A to Z" },
        ]);
      }
      if (filtersHtml) {
        filtersHtml +=
          '<button type="button" class="fia-filter__clear" data-fia-clear hidden>Clear filters</button>';
      }

      root.innerHTML =
        (filtersHtml ? '<div class="fia-courses__filters">' + filtersHtml + "</div>" : "") +
        '<div class="fia-courses__count" data-fia-count aria-live="polite"></div>' +
        '<div class="fia-courses__grid" data-fia-grid></div>';

      var grid = root.querySelector("[data-fia-grid]");
      var count = root.querySelector("[data-fia-count]");
      var searchInput = root.querySelector("[data-fia-search]");
      var selects = root.querySelectorAll("[data-fia-filter]");
      var priceSelect = root.querySelector("[data-fia-price]");
      var durationSelect = root.querySelector("[data-fia-duration]");
      var sortSelect = root.querySelector("[data-fia-sort]");
      var clearButton = root.querySelector("[data-fia-clear]");

      function applyFilters() {
        var query = searchInput ? searchInput.value.trim().toLowerCase() : "";
        var priceKey = priceSelect ? priceSelect.value : "";
        var durationKey = durationSelect ? durationSelect.value : "";
        var sortKey = sortSelect ? sortSelect.value : "";

        var active = {};
        Array.prototype.forEach.call(selects, function (select) {
          if (select.value) {
            active[select.getAttribute("data-fia-filter")] = select.value.toLowerCase();
          }
        });

        var visible = courses.filter(function (course) {
          if (query) {
            var haystack = (
              course.title + " " + course.code + " " + course.stream + " " + course.description
            ).toLowerCase();
            if (haystack.indexOf(query) === -1) return false;
          }
          for (var field in active) {
            if ((course[field] || "").toLowerCase() !== active[field]) return false;
          }
          if (priceKey && bucketKey(PRICE_BUCKETS, costOf(course)) !== priceKey) {
            return false;
          }
          if (durationKey && bucketKey(DURATION_BUCKETS, course.duration_hours || null) !== durationKey) {
            return false;
          }
          return true;
        });

        if ("price-asc" === sortKey || "price-desc" === sortKey) {
          var direction = "price-asc" === sortKey ? 1 : -1;
          visible = visible.slice().sort(function (a, b) {
            var costA = costOf(a);
            var costB = costOf(b);
            if (null === costA && null === costB) return a.title.localeCompare(b.title);
            if (null === costA) return 1; // unpriced courses sink to the bottom
            if (null === costB) return -1;
            return (costA - costB) * direction;
          });
        } else if ("title" === sortKey) {
          visible = visible.slice().sort(function (a, b) {
            return a.title.localeCompare(b.title);
          });
        }

        var anyActive = !!(query || priceKey || durationKey || Object.keys(active).length);
        if (clearButton) {
          clearButton.hidden = !anyActive;
        }

        count.textContent = anyActive
          ? "Showing " + visible.length + " of " + courses.length + " courses"
          : courses.length + (courses.length === 1 ? " course" : " courses");

        grid.innerHTML = visible.length
          ? visible.map(renderCard).join("")
          : '<div class="fia-courses__status">No courses match your filters.</div>';
      }

      function clearFilters() {
        if (searchInput) searchInput.value = "";
        Array.prototype.forEach.call(selects, function (select) {
          select.value = "";
        });
        if (priceSelect) priceSelect.value = "";
        if (durationSelect) durationSelect.value = "";
        applyFilters();
      }

      if (searchInput) {
        searchInput.addEventListener("input", applyFilters);
      }
      Array.prototype.forEach.call(selects, function (select) {
        select.addEventListener("change", applyFilters);
      });
      [priceSelect, durationSelect, sortSelect].forEach(function (select) {
        if (select) select.addEventListener("change", applyFilters);
      });
      if (clearButton) {
        clearButton.addEventListener("click", clearFilters);
      }

      applyFilters();
    }
  }

  function init() {
    var roots = document.querySelectorAll("[data-fia-courses]");
    Array.prototype.forEach.call(roots, initCatalogue);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  // Elementor editor/preview injects widgets after page load — re-init when
  // our widget is (re)rendered on the canvas. No-op on normal pages.
  if (window.jQuery) {
    window.jQuery(window).on("elementor/frontend/init", function () {
      if (window.elementorFrontend && window.elementorFrontend.hooks) {
        window.elementorFrontend.hooks.addAction(
          "frontend/element_ready/fia_courses.default",
          function ($scope) {
            var root = $scope[0].querySelector("[data-fia-courses]");
            if (root) {
              initCatalogue(root);
            }
          }
        );
      }
    });
  }
})();
