// jQuery(function ($) {

// 	// ------------- VARIABLES ------------- //
// 	var ticking = false;
// 	var isFirefox = (/Firefox/i.test(navigator.userAgent));
// 	var isIe = (/MSIE/i.test(navigator.userAgent)) || (/Trident.*rv\:11\./i.test(navigator.userAgent));
// 	var scrollSensitivitySetting = 70; //Increase/decrease this number to change sensitivity to trackpad gestures (up = less sensitive; down = more sensitive)
// 	var slideDurationSetting = 600; //Amount of time for which slide is "locked"
// 	var currentSlideNumber = 0;
// 	var totalSlideNumber = $(".background").length;

// 	// ------------- DETERMINE DELTA/SCROLL DIRECTION ------------- //
// 	function parallaxScroll(evt) {
// 		if (isFirefox) {
// 			//Set delta for Firefox
// 			delta = evt.detail * (-120);
// 		} else if (isIe) {
// 			//Set delta for IE
// 			delta = -evt.deltaY;
// 		} else {
// 			//Set delta for all other browsers
// 			delta = evt.wheelDelta;
// 		}

// 		if (ticking != true) {
// 			if (delta <= -scrollSensitivitySetting) {
// 				//Down scroll
// 				ticking = true;
// 				if (currentSlideNumber !== totalSlideNumber - 1) {
// 					currentSlideNumber++;
// 					nextItem();
// 				}
// 				slideDurationTimeout(slideDurationSetting);
// 			}
// 			if (delta >= scrollSensitivitySetting) {
// 				//Up scroll
// 				ticking = true;
// 				if (currentSlideNumber !== 0) {
// 					currentSlideNumber--;
// 				}
// 				previousItem();
// 				slideDurationTimeout(slideDurationSetting);
// 			}
// 		}
// 	}

// 	// ------------- SET TIMEOUT TO TEMPORARILY "LOCK" SLIDES ------------- //
// 	function slideDurationTimeout(slideDuration) {
// 		setTimeout(function () {
// 			ticking = false;
// 		}, slideDuration);
// 	}

// 	// ------------- ADD EVENT LISTENER ------------- //
// 	var mousewheelEvent = isFirefox ? "DOMMouseScroll" : "wheel";
// 	window.addEventListener(mousewheelEvent, _.throttle(parallaxScroll, 60), false);

// 	// ------------- SLIDE MOTION ------------- //

// 	if (window.innerWidth >= 989) {
// 		function nextItem() {
// 			var $previousSlide = $(".rfs-section").eq(currentSlideNumber - 1);
// 			$previousSlide.removeClass("up-scroll").addClass("down-scroll");
// 		}

// 		function previousItem() {
// 			var $currentSlide = $(".rfs-section").eq(currentSlideNumber);
// 			$currentSlide.removeClass("down-scroll").addClass("up-scroll");
// 		}
// 	}
// });
// document.addEventListener('DOMContentLoaded', () => {
//   const sections = Array.from(document.querySelectorAll('.rfs-section'));

//   // If no sections, do nothing → fallback to normal scroll
//   if (!sections.length) return;

//   let currentIndex = 0;
//   let isScrolling = false;

//   // Wheel accumulation (for touchpads)
//   let wheelAccum = 0;
//   const WHEEL_THRESHOLD = 120; // require a strong gesture
//   const WHEEL_RESET_MS = 250;
//   let lastWheelTime = 0;

//   const moveTo = (index) => {
//     if (isScrolling || index < 0 || index >= sections.length) return;
//     isScrolling = true;
//     currentIndex = index;

//     const targetY = sections[index].offsetTop;
//     window.scrollTo({ top: targetY, behavior: 'smooth' });

//     // Watch scroll until we "land"
//     const check = () => {
//       const diff = Math.abs(window.scrollY - targetY);
//       if (diff <= 2 || (window.innerHeight + window.scrollY >= document.body.scrollHeight - 2)) {
//         setTimeout(() => { isScrolling = false; }, 60);
//       } else {
//         requestAnimationFrame(check);
//       }
//     };
//     requestAnimationFrame(check);
//   };

//   // Wheel handler
//   window.addEventListener('wheel', (e) => {
//     // Allow normal scrolling if at the last section and scrolling down, or at the first and scrolling up
//     if (
//       (currentIndex === sections.length - 1 && e.deltaY > 0) ||
//       (currentIndex === 0 && e.deltaY < 0)
//     ) {
//       return; // Do not prevent default scrolling
//     }

//     if (isScrolling) return;
//     e.preventDefault(); // Prevent native scroll only when snapping to sections

//     const now = performance.now();
//     if (now - lastWheelTime > WHEEL_RESET_MS) wheelAccum = 0;
//     lastWheelTime = now;
//     wheelAccum += e.deltaY;

//     if (Math.abs(wheelAccum) >= WHEEL_THRESHOLD) {
//       const dir = wheelAccum > 0 ? 1 : -1;
//       moveTo(currentIndex + dir);
//       wheelAccum = 0;
//     }
//   }, { passive: false });

//   // Touch
//   let touchStartY = 0;
//   window.addEventListener('touchstart', (e) => {
//     if (isScrolling) return;
//     touchStartY = e.touches[0].clientY;
//   }, { passive: true });

//   window.addEventListener('touchend', (e) => {
//     if (isScrolling) return;
//     const touchEndY = e.changedTouches[0].clientY;
//     const delta = touchStartY - touchEndY;
//     const SWIPE_THRESHOLD = 80;

//     // Allow normal scrolling if at boundaries
//     if (
//       (delta > SWIPE_THRESHOLD && currentIndex < sections.length - 1) ||
//       (delta < -SWIPE_THRESHOLD && currentIndex > 0)
//     ) {
//       moveTo(currentIndex + (delta > 0 ? 1 : -1));
//     }
//   }, { passive: true });

//   // Keyboard
//   window.addEventListener('keydown', (e) => {
//     if (isScrolling) return;

//     if (e.key === 'ArrowDown' && currentIndex < sections.length - 1) {
//       e.preventDefault();
//       moveTo(currentIndex + 1);
//     } else if (e.key === 'ArrowUp' && currentIndex > 0) {
//       e.preventDefault();
//       moveTo(currentIndex - 1);
//     }
//   });

//   // Update currentIndex based on scroll position
//   const updateCurrentIndex = () => {
//     const y = window.scrollY;
//     let nearest = 0;
//     let minDiff = Infinity;
//     sections.forEach((s, i) => {
//       const d = Math.abs(s.offsetTop - y);
//       if (d < minDiff) {
//         minDiff = d;
//         nearest = i;
//       }
//     });
//     currentIndex = nearest;
//   };

//   // Initial section detection
//   updateCurrentIndex();

//   // Update currentIndex on scroll to handle manual scrolling (e.g., past last section)
//   window.addEventListener('scroll', () => {
//     if (isScrolling) return;
//     updateCurrentIndex();
//   });
// });

jQuery(document).ready(function ($) {
  $(".close-btn").on("click", function () {
    console.log("Close button clicked");
    const $offCanvas = $(this).closest(".e-off-canvas");
    const $main = $offCanvas.find(".e-off-canvas__main");

    $main.addClass("fadeInRight");

    setTimeout(function () {
      $main.removeClass("fadeInRight");
      $offCanvas.attr("aria-hidden", "true");
      // Remove no-scroll related classes from body
      $("body").removeClass("e-off-canvas__no-scroll");
    }, 100);
  });
});

// jQuery(document).ready(function ($) {
//   function isInViewport(element) {
//     if (!element.length) {
//       console.log('Element .rfs-show-header-next not found in DOM');
//       return false;
//     }
//     const rect = element.get(0).getBoundingClientRect();
//     const windowHeight = window.innerHeight || document.documentElement.clientHeight;
//     const windowWidth = window.innerWidth || document.documentElement.clientWidth;
//     return (
//       rect.top < windowHeight &&
//       rect.bottom > 0 &&
//       rect.left < windowWidth &&
//       rect.right > 0
//     );
//   }

//   function toggleHeaderVisibility() {
//     if ($('.home-banner-scroll').length && isInViewport($('.home-banner-scroll'))) {
//       $('.rfs-header-horizontal').css('display', 'none');
//       $(' .rfs-header-horizontal').css('width', '100%');
//       $('.rfs-header-no-menu').css('display', 'block');
//     } else {
//       $('.rfs-header-horizontal').css('display', 'block');
//       $('.rfs-header-no-menu').css('display', 'none');
//     }
//   }

//   // Initial check
//   console.log('Initial check on page load');
//   toggleHeaderVisibility();

//   // Throttled scroll and resize events
//   let ticking = false;
//   $(window).on('scroll resize', function () {
//     if (!ticking) {
//       window.requestAnimationFrame(function () {
//         toggleHeaderVisibility();
//         ticking = false;
//       });
//       ticking = true;
//     }
//   });

// });

// scroll behavior home

// script.js

jQuery(document).ready(function ($) {
  const sections = document.querySelectorAll(".rfs-home-slides");
  const listItems = $(".elementor-icon-list-items li");
  const navDots = $(".home-nav-dots");

  const observer = new IntersectionObserver(
    (entries) => {
      let anyVisible = false;

      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          anyVisible = true;

          // 🔹 Keep your original visible functionality
          $(".rfs-home-slides").removeClass("visible");
          $(entry.target).addClass("visible");

          // 🔹 Add active class to corresponding li
          listItems.removeClass("active");
          const index = Array.from(sections).indexOf(entry.target);
          if (index >= 0 && index < listItems.length) {
            listItems.eq(index).addClass("active");
          }
        }
      });

      // 🔹 Show/hide nav dots based on visibility
      if (anyVisible) {
        navDots.css("display", "block");
      } else {
        navDots.css("display", "none");
      }
    },
    {
      threshold: 0.6, // 60% visible = active
    }
  );

  sections.forEach((section) => {
    observer.observe(section);
  });

  // 🔹 Click event on dots -> scroll to section
  // Detect event type
  const eventType = "ontouchstart" in window ? "touchend" : "click";

  listItems.on(eventType, function () {
    const index = $(this).index();
    const targetSection = sections[index];
    if (targetSection) {
      targetSection.scrollIntoView({
        behavior: "smooth",
        block: "start",
      });
    }
  });
});

// mobile slider for product grid
jQuery(document).ready(function ($) {
  function initSlickSlider() {
    if ($(window).width() < 1024) {
      $(".home-product-grid .rfs-product-grid")
        .not(".slick-initialized")
        .slick({
          dots: true,
          infinite: true,
          arrows: false,
          speed: 300,
          slidesToShow: 2, // Default for < 1024px
          adaptiveHeight: false,
          responsive: [
            {
              breakpoint: 600, // For screens < 600px
              settings: {
                slidesToShow: 1,
              },
            },
          ],
        });
    } else {
      // Destroy slick if already initialized and screen is >= 1024px
      if (
        $(".home-product-grid .rfs-product-grid").hasClass("slick-initialized")
      ) {
        $(".home-product-grid .rfs-product-grid").slick("unslick");
      }
    }
  }

  // Run on page load
  initSlickSlider();

  // Re-run on window resize
  $(window).on("resize", function () {
    initSlickSlider();
  });
});
