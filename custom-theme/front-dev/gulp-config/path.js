import {config} from './config.js'

const paths = {
  style: `style/build/*.${config.styleSyntax}`,
  watchStyle: `style/**/*.${config.styleSyntax}`,
  js: `js/build/**/*.js`,
  watchJs: `js/**/*.js`,
  fonts: `fonts/`,
  images: `images/`,
  svg: `svg/`,
  svgIconAT: `svg/account-type/`,
  svgIconButtons: `svg/buttons/`,
  svgIconImages: `svg/images/`,
  svgIcon: `svg/icons/`,
  favicon: `favicon/`,
  logotype: `logotype/`
}

export const dir = {
  style: {
    src: `${config.src}/${paths.style}`,
    build: `${config.build}/css`,
    watcher: `${config.src}/${paths.watchStyle}`,
  },
  js: {
    src: `${config.src}/${paths.js}`,
    build: `${config.build}/js`,
    watcher: `${config.src}/${paths.watchJs}`,
  },
  images: {
    src: `${config.src}/${paths.images}**/*.{jpg,png,gif,webp,svg}`,
    build: `${config.build}/${paths.images}`
  },
  svg: {
    src: `${config.src}/${paths.svg}*.svg`,
    build: `${config.build}/${paths.svg}`
  },
  svgSymbols: {
    srcIcon: `${config.src}/${paths.svgIcon}**/*.svg`,
    buildIcon: `${config.build}/${paths.svgIcon}`
  },
  fonts: {
    src: `${config.src}/${paths.fonts}**/*.*`,
    build: `${config.build}/${paths.fonts}`
  },
  php: {
    build: `${config.themePath}/**/*.php`,
    childTheme: `${config.childThemePath}/**/*.php`,
  }
}