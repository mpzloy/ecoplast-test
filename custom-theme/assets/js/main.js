/******/ (function() { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./src/js/body-overflow.js":
/*!*********************************!*\
  !*** ./src/js/body-overflow.js ***!
  \*********************************/
/***/ (function(__unused_webpack___webpack_module__, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   removeBodyOverflow: function() { return /* binding */ removeBodyOverflow; },
/* harmony export */   setBodyOverflow: function() { return /* binding */ setBodyOverflow; }
/* harmony export */ });
var body = document.body;
var setBodyOverflow = function setBodyOverflow() {
  body.classList.add('overflow');
};
var removeBodyOverflow = function removeBodyOverflow() {
  body.classList.remove('overflow');
};


/***/ }),

/***/ "./src/js/header-menu.js":
/*!*******************************!*\
  !*** ./src/js/header-menu.js ***!
  \*******************************/
/***/ (function(__unused_webpack___webpack_module__, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": function() { return /* binding */ headerMenu; }
/* harmony export */ });
/* harmony import */ var _body_overflow_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ./body-overflow.js */ "./src/js/body-overflow.js");

function headerMenu() {
  var header = document.querySelector('.header');
  var burger = header.querySelector('.header__burger .burger');
  var headerNav = header.querySelector('.header__nav');
  var closeMenu = function closeMenu() {
    if (burger && header) {
      burger.classList.remove('active');
      header.classList.remove('menuShowed');
      (0,_body_overflow_js__WEBPACK_IMPORTED_MODULE_0__.removeBodyOverflow)();
    }
  };
  if (burger && header) {
    burger.addEventListener('click', function () {
      burger.classList.toggle('active');
      if (!header.classList.contains('menuShowed')) {
        (0,_body_overflow_js__WEBPACK_IMPORTED_MODULE_0__.setBodyOverflow)();
      } else {
        (0,_body_overflow_js__WEBPACK_IMPORTED_MODULE_0__.removeBodyOverflow)();
      }
      header.classList.toggle('menuShowed');
    });
    document.body.addEventListener('click', function (e) {
      if (!e.target.closest('.menuShowed')) {
        closeMenu();
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1440 && headerNav.classList.contains('menuShowed')) {
        closeMenu();
      }
    });
  }
  return {
    closeMenu: closeMenu
  };
}

/***/ })

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/define property getters */
/******/ 	!function() {
/******/ 		// define getter/value functions for harmony exports
/******/ 		__webpack_require__.d = function(exports, definition) {
/******/ 			if(Array.isArray(definition)) {
/******/ 				var i = 0;
/******/ 				while(i < definition.length) {
/******/ 					var key = definition[i++];
/******/ 					var binding = definition[i++];
/******/ 					if(!__webpack_require__.o(exports, key)) {
/******/ 						if(binding === 0) {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, value: definition[i++] });
/******/ 						} else {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, get: binding });
/******/ 						}
/******/ 					} else if(binding === 0) { i++; }
/******/ 				}
/******/ 			} else {
/******/ 				for(var key in definition) {
/******/ 					if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 						Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 					}
/******/ 				}
/******/ 			}
/******/ 		};
/******/ 	}();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	!function() {
/******/ 		__webpack_require__.o = function(obj, prop) { return Object.prototype.hasOwnProperty.call(obj, prop); }
/******/ 	}();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	!function() {
/******/ 		// define __esModule on exports
/******/ 		__webpack_require__.r = function(exports) {
/******/ 			if(typeof Symbol !== 'undefined' && Symbol.toStringTag) {
/******/ 				Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 			}
/******/ 			Object.defineProperty(exports, '__esModule', { value: true });
/******/ 		};
/******/ 	}();
/******/ 	
/************************************************************************/
var __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
!function() {
/*!******************************!*\
  !*** ./src/js/build/main.js ***!
  \******************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _header_menu_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ../header-menu.js */ "./src/js/header-menu.js");

document.addEventListener('DOMContentLoaded', function () {
  (0,_header_menu_js__WEBPACK_IMPORTED_MODULE_0__["default"])();
  var footerlink = document.querySelectorAll('.footer__nav .nav-item-has-children > a');
  footerlink.forEach(function (item) {
    item.addEventListener('click', function (e) {
      if (item.getAttribute('href') === '#') {
        e.preventDefault();
      }
    });
  });
});
}();
/******/ })()
;
//# sourceMappingURL=main.js.map