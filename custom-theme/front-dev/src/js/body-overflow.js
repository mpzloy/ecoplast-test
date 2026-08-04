const body = document.body;
const setBodyOverflow = () => {
  body.classList.add('overflow');
}

const removeBodyOverflow = () => {
  body.classList.remove('overflow');
}

export {setBodyOverflow, removeBodyOverflow};