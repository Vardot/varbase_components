/**
 * @file
 * Sends a phone number with the country code that its field shows.
 */
// cspell:ignore countrychange
(($, Drupal, once) => {
  // A field with its own pattern sends the number as typed.
  const fields = '.iti--separate-dial-code input[type="tel"]:not([pattern])';

  Drupal.behaviors.varbaseComponentsPhoneNumber = {
    attach(context) {
      once("varbase-phone-number", fields, context).forEach((field) => {
        const code = field
          .closest(".iti")
          .querySelector(".iti__selected-dial-code");
        const sent = document.createElement("input");
        sent.type = "hidden";
        sent.name = field.name;

        const update = () => {
          // "00" in front of a number is the same as "+".
          const number = field.value.trim().replace(/^00/, "+");
          const shown =
            number.startsWith("+") || !/\d/.test(number)
              ? number
              : `${code.textContent} ${number}`.trim();
          // A number the library does not know is sent as typed.
          sent.value = $(field).intlTelInput("isValidNumber")
            ? $(field).intlTelInput("getNumber", 1)
            : shown;
          const tooLong =
            field.maxLength > 0 && sent.value.length > field.maxLength;
          // The server takes the last value of a name.
          if (number && !tooLong) {
            field.after(sent);
          } else {
            sent.remove();
          }
        };

        $(field).on("input change countrychange", update);
        // A stored number without a code stays as it is.
        if (field.defaultValue.startsWith("+")) {
          update();
        }
      });
    },
  };
})(jQuery, Drupal, once);
