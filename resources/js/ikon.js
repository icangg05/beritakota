/*
 | Ikon Font Awesome situs publik.
 |
 | Hanya ikon yang dipakai di Blade yang ikut dibundel (beberapa puluh KB), menggantikan public/js/all.min.js
 | (1,5 MB berisi seluruh ikon). Cara pakainya di Blade tetap: <i class="fa-solid fa-house"></i>; elemen itu
 | diganti <svg> setelah halaman siap, termasuk yang ditambahkan belakangan.
 |
 | Menambah ikon baru di Blade: impor di sini lalu masukkan ke library.add(). Ikon yang belum didaftarkan tidak
 | tampil; tests/Feature/FrontendTest.php memeriksa semua ikon di resources/views sudah terdaftar.
 */
import { dom, library } from '@fortawesome/fontawesome-svg-core';
import {
    faFacebook,
    faFacebookF,
    faInstagram,
    faTelegram,
    faWhatsapp,
    faXTwitter,
} from '@fortawesome/free-brands-svg-icons';
import { faCalendarDays, faClock } from '@fortawesome/free-regular-svg-icons';
import {
    faAngleLeft,
    faAngleRight,
    faArrowLeft,
    faArrowRight,
    faArrowUpRightFromSquare,
    faBarsStaggered,
    faBookOpen,
    faCheck,
    faChevronDown,
    faCircleCheck,
    // Jam penuh (pil "Terbaru" di sidebar); faClock tanpa akhiran adalah jam garis fa-regular di baris tanggal.
    faClock as faClockPenuh,
    faExpand,
    faFire,
    faFolder,
    faFolderOpen,
    faHouse,
    faLayerGroup,
    faLink,
    faMagnifyingGlass,
    faMoon,
    faNewspaper,
    faPlay,
    faRightToBracket,
    faRotateRight,
    faSpinner,
    faSun,
    faTableColumns,
    faTowerBroadcast,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';

library.add(
    // fa-brands
    faFacebook,
    faFacebookF,
    faInstagram,
    faTelegram,
    faWhatsapp,
    faXTwitter,
    // fa-regular
    faCalendarDays,
    faClock,
    // fa-solid
    faAngleLeft,
    faAngleRight,
    faArrowLeft,
    faArrowRight,
    faArrowUpRightFromSquare,
    faBarsStaggered,
    faBookOpen,
    faCheck,
    faChevronDown,
    faCircleCheck,
    faClockPenuh,
    faExpand,
    faFire,
    faFolder,
    faFolderOpen,
    faHouse,
    faLayerGroup,
    faLink,
    faMagnifyingGlass,
    faMoon,
    faNewspaper,
    faPlay,
    faRightToBracket,
    faRotateRight,
    faSpinner,
    faSun,
    faTableColumns,
    faTowerBroadcast,
    faXmark,
);

dom.watch();
