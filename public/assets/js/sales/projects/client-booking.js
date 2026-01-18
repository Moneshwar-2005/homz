// Client Booking - Signature and Form Handling
document.addEventListener("DOMContentLoaded", function () {
  // --- Drawing Logic ---
  const canvas = document.getElementById("signature-pad");
  let signaturePad = null;
  if (canvas) {
    signaturePad = new SignaturePad(canvas, {
      backgroundColor: "rgba(255, 255, 255, 0)",
      penColor: "rgb(0, 0, 0)",
    });

    function resizeCanvas() {
      const ratio = Math.max(window.devicePixelRatio || 1, 1);
      canvas.width = canvas.offsetWidth * ratio;
      canvas.height = canvas.offsetHeight * ratio;
      canvas.getContext("2d").scale(ratio, ratio);
      signaturePad.clear();
    }

    window.addEventListener("resize", resizeCanvas);
    resizeCanvas();

    document
      .getElementById("clear_signature")
      .addEventListener("click", function () {
        signaturePad.clear();
      });
  }

  // --- Cropping Logic ---
  let cropper = null;
  const signatureFile = document.getElementById("signature-file");
  const cropImage = document.getElementById("crop-image");
  const cropWrapper = document.getElementById("crop-wrapper");
  const cropActions = document.getElementById("crop-actions");
  const btnCrop = document.getElementById("btn-crop");
  const btnResetCrop = document.getElementById("btn-reset-crop");
  const croppedPreview = document.getElementById("cropped-preview");
  const croppedResult = document.getElementById("cropped-result");
  let finalCroppedData = null;

  signatureFile.addEventListener("change", function (e) {
    const files = e.target.files;
    if (files && files.length > 0) {
      const reader = new FileReader();
      reader.onload = function (event) {
        cropImage.src = event.target.result;
        cropWrapper.style.display = "block";
        cropActions.style.display = "block";
        croppedPreview.style.display = "none";

        if (cropper) cropper.destroy();

        cropper = new Cropper(cropImage, {
          viewMode: 1,
          background: false,
          autoCropArea: 0.8,
          responsive: true,
        });
      };
      reader.readAsDataURL(files[0]);
    }
  });

  btnCrop.addEventListener("click", function () {
    if (!cropper) return;
    const canvasData = cropper.getCroppedCanvas({
      maxWidth: 1000,
      maxHeight: 1000,
    });
    finalCroppedData = canvasData.toDataURL("image/png");
    croppedResult.src = finalCroppedData;
    croppedPreview.style.display = "block";
    cropWrapper.style.display = "none";
    cropActions.style.display = "none";
  });

  btnResetCrop.addEventListener("click", function () {
    signatureFile.value = "";
    cropWrapper.style.display = "none";
    cropActions.style.display = "none";
    croppedPreview.style.display = "none";
    finalCroppedData = null;
    if (cropper) cropper.destroy();
  });

  // --- Mode Switching ---
  window.switchSignatureMode = function (mode) {
    document
      .querySelectorAll(".signature-tab-btn")
      .forEach((btn) => btn.classList.remove("active"));
    event.currentTarget.classList.add("active");

    document.getElementById("signature_mode").value = mode;
    if (mode === "draw") {
      document.getElementById("draw-mode").style.display = "block";
      document.getElementById("upload-mode").style.display = "none";
    } else {
      document.getElementById("draw-mode").style.display = "none";
      document.getElementById("upload-mode").style.display = "block";
    }
  };

  // --- Submission Logic ---
  const bookingForm = document.getElementById("bookingConfirmationForm");
  if (bookingForm) {
    bookingForm.addEventListener("submit", function (e) {
      const mode = document.getElementById("signature_mode").value;
      let signatureData = null;

      if (mode === "draw") {
        if (signaturePad.isEmpty()) {
          e.preventDefault();
          alert("Please provide a signature.");
          return;
        }
        signatureData = signaturePad.toDataURL();
      } else {
        if (!finalCroppedData) {
          e.preventDefault();
          alert("Please upload and crop your signature image.");
          return;
        }
        signatureData = finalCroppedData;
      }

      document.getElementById("signature_input").value = signatureData;

      const btn = document.getElementById("confirm_btn");
      const spinner = document.getElementById("loading_spinner");
      btn.disabled = true;
      btn.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';
      spinner.style.display = "block";
    });
  }

  // --- Global File Size Validation ---
  document.addEventListener(
    "change",
    function (e) {
      if (e.target && e.target.type === "file") {
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (e.target.files && e.target.files.length > 0) {
          const file = e.target.files[0];
          if (file.size > maxSize) {
            alert("File is too large! Maximum allowed size is 5MB.");
            e.target.value = ""; // Clear the input
          }
        }
      }
    },
    true,
  );
});
