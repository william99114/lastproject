document.addEventListener("DOMContentLoaded", () => {

    const inputs = document.querySelectorAll(".otp-input");
    const hidden = document.getElementById("totp");

    if (!inputs.length || !hidden) return;

    inputs.forEach((input, index) => {

        input.addEventListener("input", () => {

            input.value = input.value.replace(/[^0-9]/g, "");

            if (input.value && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }

            if (index === inputs.length - 1 && input.value) {
                input.blur();
            }

            combine();
        });

        input.addEventListener("keydown", e => {
            if (e.key === "Backspace" && input.value === "" && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });

    function combine() {
        hidden.value = Array.from(inputs).map(i => i.value).join("");
    }

});
