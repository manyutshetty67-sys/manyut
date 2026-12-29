$(document).ready(function () {
    const $form = $("#regForm");
    const photoInput = document.getElementById("photo");
    const photoPreview = document.getElementById("photoPreview");
    const photoPlaceholder = document.getElementById("photoPlaceholder");
    const photoError = document.getElementById("photoError");
    const maxPhotoSize = 2 * 1024 * 1024;

    // Show the selected passport photo before submitting.
    $("#photo").on("change", function () {
        photoError.textContent = "";
        const file = this.files && this.files[0];

        if (!file) {
            photoPreview.hidden = true;
            photoPreview.removeAttribute("src");
            photoPlaceholder.hidden = false;
            return;
        }

        if (!["image/jpeg", "image/png"].includes(file.type)) {
            this.value = "";
            photoPreview.hidden = true;
            photoPlaceholder.hidden = false;
            photoError.textContent = "Please select a JPG or PNG image.";
            return;
        }

        if (file.size > maxPhotoSize) {
            this.value = "";
            photoPreview.hidden = true;
            photoPlaceholder.hidden = false;
            photoError.textContent = "Photo must be 2 MB or smaller.";
            return;
        }

        const reader = new FileReader();
        reader.onload = function (event) {
            photoPreview.src = event.target.result;
            photoPreview.hidden = false;
            photoPlaceholder.hidden = true;
        };
        reader.readAsDataURL(file);
    });

    // Allow digits only in mobile-number fields.
    $("#mobile, #guardian_mobile, #emergency_contact").on("input", function () {
        this.value = this.value.replace(/\D/g, "").slice(0, 10);
    });

    // Validate before sending the form to PHP.
    $form.on("submit", function (event) {
        const mobileFields = ["#mobile", "#guardian_mobile", "#emergency_contact"];

        for (const selector of mobileFields) {
            const value = $(selector).val().trim();
            if (!/^[0-9]{10}$/.test(value)) {
                alert("Please enter a valid 10-digit number in all mobile number fields.");
                $(selector).trigger("focus");
                event.preventDefault();
                return;
            }
        }

        if (!photoInput.files || !photoInput.files[0]) {
            alert("Please upload your passport-size photo.");
            event.preventDefault();
            return;
        }

        const photo = photoInput.files[0];
        if (!["image/jpeg", "image/png"].includes(photo.type) || photo.size > maxPhotoSize) {
            alert("Please choose a JPG or PNG photo of 2 MB or smaller.");
            event.preventDefault();
            return;
        }
    });

    // Reset the photo preview when the reset button is used.
    $form.on("reset", function () {
        window.setTimeout(function () {
            photoPreview.hidden = true;
            photoPreview.removeAttribute("src");
            photoPlaceholder.hidden = false;
            photoError.textContent = "";
        }, 0);
    });
});
