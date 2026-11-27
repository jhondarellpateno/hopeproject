(() => {
  const slider = document.querySelector("[data-manager-slider]");
  if (!slider) return;

  const track = slider.querySelector(".manager-slider-track");
  const slides = Array.from(slider.querySelectorAll(".manager-slide"));
  const prevBtn = slider.querySelector(".slider-btn-prev");
  const nextBtn = slider.querySelector(".slider-btn-next");
  const dots = Array.from(slider.querySelectorAll(".slider-dot"));

  if (!track || slides.length === 0) return;

  let index = 0;
  let timer = null;

  const goTo = (nextIndex) => {
    index = (nextIndex + slides.length) % slides.length;
    track.style.transform = `translateX(-${index * 100}%)`;
    dots.forEach((dot, i) => {
      dot.classList.toggle("is-active", i === index);
      dot.setAttribute("aria-pressed", i === index ? "true" : "false");
    });
  };

  const startAutoPlay = () => {
    stopAutoPlay();
    timer = window.setInterval(() => goTo(index + 1), 4000);
  };

  const stopAutoPlay = () => {
    if (timer !== null) {
      window.clearInterval(timer);
      timer = null;
    }
  };

  if (prevBtn) {
    prevBtn.addEventListener("click", () => {
      goTo(index - 1);
      startAutoPlay();
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener("click", () => {
      goTo(index + 1);
      startAutoPlay();
    });
  }

  dots.forEach((dot, i) => {
    dot.addEventListener("click", () => {
      goTo(i);
      startAutoPlay();
    });
  });

  slider.addEventListener("mouseenter", stopAutoPlay);
  slider.addEventListener("mouseleave", startAutoPlay);
  slider.addEventListener("focusin", stopAutoPlay);
  slider.addEventListener("focusout", startAutoPlay);

  goTo(0);
  startAutoPlay();
})();
