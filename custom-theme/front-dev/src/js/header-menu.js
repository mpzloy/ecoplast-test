import {setBodyOverflow, removeBodyOverflow} from './body-overflow.js';

export default function headerMenu() {
  const header = document.querySelector('.header');
  const burger = header.querySelector('.header__burger .burger');
  const headerNav = header.querySelector('.header__nav');

  const closeMenu = () => {
    if (burger && header) {
      burger.classList.remove('active');
      header.classList.remove('menuShowed');
      removeBodyOverflow();
    }
  };

  if (burger && header) {
    burger.addEventListener('click', () => {

      burger.classList.toggle('active');

      if (!header.classList.contains('menuShowed')) {
        setBodyOverflow();
      } else {
        removeBodyOverflow();
      }

      header.classList.toggle('menuShowed');
    });

    document.body.addEventListener('click', (e) => {
      if (!e.target.closest('.menuShowed')) {
        closeMenu();
      }
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 1440 && headerNav.classList.contains('menuShowed')) {
        closeMenu();
      }
    })
  }

  return {
    closeMenu
  };
}