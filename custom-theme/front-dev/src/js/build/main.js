import headerMenu from "../header-menu.js";

document.addEventListener('DOMContentLoaded', () => {
  headerMenu()

  let footerlink = document.querySelectorAll('.footer__nav .nav-item-has-children > a')

  footerlink.forEach((item) => {
    item.addEventListener('click', (e) => {

      if (item.getAttribute('href') === '#') {
        e.preventDefault()
      }

    })
  })
})
