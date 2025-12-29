jQuery(document).ready(function ($) {
  // Form validation and inline error handling
  var form = $("#aegf-main-form");
  var submitButton = $("#aegf-submit-button");
  var emailCheckTimeout = null;
  var isFormSubmitting = false;

  // Add error class to form groups with errors
  $(".personal-info-group").each(function () {
    var input = $(this).find(".personal-info-field");
    var errorDiv = $(this).find(".inline-error");

    if (input.length && errorDiv.length) {
      // Clear error on input
      input.on("input change", function () {
        if ($(this).hasClass("error-field")) {
          $(this).removeClass("error-field");
          errorDiv.hide().html("");
        }
      });

      // Validate on blur
      input.on("blur", function () {
        validateField($(this));
      });
    }
  });

  // Real-time email validation
  $("#email").on("input", function () {
    var email = $(this).val();
    var emailCheckStatus = $("#email-check-status");

    // Clear previous timeout
    if (emailCheckTimeout) {
      clearTimeout(emailCheckTimeout);
    }

    // Validate email format
    if (!isValidEmail(email)) {
      if (email.length > 0) {
        showFieldError(
          $(this),
          "Bitte geben Sie eine gültige E-Mail-Adresse ein."
        );
      }
      emailCheckStatus.hide().html("");
      return;
    }

    // Clear any existing error
    if ($(this).hasClass("error-field")) {
      $(this).removeClass("error-field");
      $("#email-error").hide().html("");
    }

    // Show checking status
    emailCheckStatus
      .html('<span class="checking">Überprüfe E-Mail-Adresse...</span>')
      .show();

    // Debounce email check
    emailCheckTimeout = setTimeout(function () {
      checkEmailAvailability(email);
    }, 500);
  });

  // Form submit validation - FIXED: Allow form submission after validation
  form.on("submit", function (e) {
    var isValid = true;
    var firstErrorField = null;

    $(".personal-info-field").each(function () {
      if (!validateField($(this))) {
        isValid = false;
        if (!firstErrorField) {
          firstErrorField = $(this);
        }
      }
    });

    if (!$("#teilnahmebedingungen").is(":checked")) {
      showFieldError(
        $("#teilnahmebedingungen"),
        "Bitte akzeptieren Sie die Teilnahmebedingungen."
      );
      isValid = false;
    }

    if (!isValid) {
      e.preventDefault();
      if (firstErrorField) {
        $("html, body").animate(
          { scrollTop: firstErrorField.offset().top - 100 },
          500
        );
      }
      return false;
    }

    $("#aegf-submit-button").prop("disabled", true).text("Wird übermittelt...");
  });

  // Field validation function
  function validateField(field) {
    var fieldId = field.attr("id");
    var value = field.val().trim();
    var isValid = true;
    var errorMessage = "";

    switch (fieldId) {
      case "anrede":
        if (!value) {
          errorMessage = "Bitte wählen Sie eine Anrede aus.";
          isValid = false;
        }
        break;

      case "vorname":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihren Vornamen ein.";
          isValid = false;
        } else if (value.length < 2) {
          errorMessage = "Der Vorname muss mindestens 2 Zeichen lang sein.";
          isValid = false;
        }
        break;

      case "nachname":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihren Nachnamen ein.";
          isValid = false;
        } else if (value.length < 2) {
          errorMessage = "Der Nachname muss mindestens 2 Zeichen lang sein.";
          isValid = false;
        }
        break;

      case "adresse":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihre Adresse ein.";
          isValid = false;
        }
        break;

      case "plz":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihre PLZ ein.";
          isValid = false;
        } else if (!/^[0-9]{4,5}$/.test(value)) {
          errorMessage = "Bitte geben Sie eine gültige PLZ ein (4-5 Ziffern).";
          isValid = false;
        }
        break;

      case "ort":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihren Ort ein.";
          isValid = false;
        }
        break;

      case "email":
        if (!value) {
          errorMessage = "Bitte geben Sie Ihre E-Mail-Adresse ein.";
          isValid = false;
        } else if (!isValidEmail(value)) {
          errorMessage = "Bitte geben Sie eine gültige E-Mail-Adresse ein.";
          isValid = false;
        }
        break;

      case "telefon":
        if (value && !/^[0-9+\-\s\(\)]{6,20}$/.test(value)) {
          errorMessage = "Bitte geben Sie eine gültige Telefonnummer ein.";
          isValid = false;
        }
        break;
    }

    if (!isValid) {
      showFieldError(field, errorMessage);
    } else {
      if (field.hasClass("error-field")) {
        field.removeClass("error-field");
        $("#" + fieldId + "-error")
          .hide()
          .html("");
      }
    }

    return isValid;
  }

  // Show field error
  function showFieldError(field, message) {
    field.addClass("error-field");
    var errorDiv = $("#" + field.attr("id") + "-error");
    if (errorDiv.length) {
      errorDiv.html(message).show();
    }
  }

  // Email validation
  function isValidEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  // Check email availability via AJAX (optional - can be removed if causing issues)
  function checkEmailAvailability(email) {
    $.ajax({
      url: aegf_ajax.ajax_url,
      type: "POST",
      data: {
        action: "aegf_check_email",
        nonce: aegf_ajax.nonce,
        email: email,
      },
      dataType: "json",
      success: function (response) {
        var emailCheckStatus = $("#email-check-status");
        var emailField = $("#email");

        if (response.success) {
          emailCheckStatus
            .html('<span class="available">✓ E-Mail-Adresse verfügbar</span>')
            .show();
          if (emailField.hasClass("error-field")) {
            emailField.removeClass("error-field");
            $("#email-error").hide().html("");
          }
        } else {
          showFieldError(emailField, response.message);
          emailCheckStatus.hide().html("");
        }
      },
      error: function () {
        $("#email-check-status")
          .html('<span class="error">Fehler bei der Überprüfung</span>')
          .show();
      },
    });
  }

  // Initialize field states based on existing errors
  $(".personal-info-field").each(function () {
    var errorDiv = $("#" + $(this).attr("id") + "-error");
    if (errorDiv.text().trim() !== "") {
      $(this).addClass("error-field");
    }
  });
});
