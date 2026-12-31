<?php
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
include __DIR__ . '/saveFaceImage.php';

saveFaceImage($koneksi, 'faces', 'ms_patient', 'face_image', 'id_patient');
