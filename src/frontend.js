window.addEventListener("DOMContentLoaded", () => {
	const allFlipbox = document.querySelectorAll(".eb-flipbox-container");
	if (allFlipbox.length === 0) return false;

	allFlipbox.forEach((item, index) => {
		// Box link: the back side navigates to its data-link URL.
		const linkedBack = item.querySelector(".eb-flipbox-back[data-link]");
		if (linkedBack) {
			const boxLink = linkedBack.getAttribute("data-link") || "";
			const scheme = boxLink.replace(/[\u0000-\u0020\u007F]/g, "").match(/^([a-z][a-z0-9+.-]*):/i);
			if (boxLink.trim() && (!scheme || /^(https?|mailto|tel)$/i.test(scheme[1]))) {
				linkedBack.addEventListener("click", function () {
					if ("true" === linkedBack.getAttribute("data-new-tab")) {
						window.open(boxLink, "_blank", "noopener");
					} else {
						window.location.href = boxLink;
					}
				});
			}
		}

		let flipMode = item.getAttribute("data-flip-mode");
		let flipType = item.getAttribute("data-flip-type");
		let flipMouseLeave = item.getAttribute("data-flip-mouseleave");
		let flipper = item.querySelector(".eb-flipper");

		// flip on click
		if (flipper && "click" === flipMode) {
			// Make the box reachable and usable from the keyboard. A box that
			// holds its own link or button keeps those as the interactive
			// elements: it gets no button role and no tab stop of its own.
			const isButton = !flipper.querySelector("a, button");
			const frontFace = flipper.querySelector(".eb-flipbox-front");
			const backFace = flipper.querySelector(".eb-flipbox-back");
			// With "Back" as the default side the box rests on its back.
			const backFirst = flipper.classList.contains("back-is-selected");
			const isFlipped = function () {
				return flipper.classList.contains(flipType);
			};
			const showsBack = function (flipped) {
				return backFirst !== flipped;
			};
			// The face that isn't showing is still in the DOM. Keep it out of the
			// button's accessible name and out of reach until it is turned to.
			const hideFace = function (face, hidden) {
				if (!face) return;
				if (hidden) {
					face.setAttribute("inert", "");
					face.setAttribute("aria-hidden", "true");
				} else {
					face.removeAttribute("inert");
					face.removeAttribute("aria-hidden");
				}
			};

			if (isButton) {
				flipper.setAttribute("tabindex", "0");
				flipper.setAttribute("role", "button");
				flipper.setAttribute("aria-pressed", "false");
			}

			const setFlipped = function (flipped) {
				flipper.classList.toggle(flipType, flipped);
				if (isButton) {
					flipper.setAttribute("aria-pressed", flipped ? "true" : "false");
					hideFace(frontFace, showsBack(flipped));
					hideFace(backFace, !showsBack(flipped));
				}
			};
			setFlipped(false);

			// Tabbing onto a link on the face that isn't showing turns the box to it.
			if (!isButton) {
				flipper.addEventListener("focusin", function (event) {
					const onBack = backFace && backFace.contains(event.target);
					const onFront = frontFace && frontFace.contains(event.target);
					if ((onBack && !showsBack(isFlipped())) || (onFront && showsBack(isFlipped()))) {
						setFlipped(!isFlipped());
					}
				});
			}

			flipper.addEventListener("click", function (event) {
				setFlipped(!isFlipped());
			});

			// Enter or Space on the box itself flips it, like a button
			flipper.addEventListener("keydown", function (event) {
				if (event.target !== flipper) return;
				if (event.key === "Enter" || event.key === " " || event.key === "Spacebar") {
					event.preventDefault();
					setFlipped(!isFlipped());
				}
			});

			// use mouse leave event
			if ("true" === flipMouseLeave) {
				flipper.addEventListener("mouseleave", function (event) {
					if (flipper.classList.contains(flipType)) {
						setFlipped(false);
					}
				});
			}
		}
	});
});
