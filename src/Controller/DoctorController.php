<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Repository\DoctorRepository;
use App\Repository\SpecialtyRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DoctorController extends AbstractController
{
    #[Route('/medecins', name: 'app_doctors')]
    public function list(
        Request $request,
        DoctorRepository $doctorRepository,
        SpecialtyRepository $specialtyRepository
    ): Response {
        $name = trim((string) $request->query->get('name', ''));
        $location = trim((string) $request->query->get('location', ''));
        $specialtyId = $request->query->getInt('specialty');

        $doctors = $doctorRepository->search(
            $name ?: null,
            $specialtyId ?: null,
            $location ?: null
        );

        return $this->render('doctor/list.html.twig', [
            'doctors' => $doctors,
            'specialties' => $specialtyRepository->findBy([], ['name' => 'ASC']),
            'name' => $name,
            'location' => $location,
            'selectedSpecialty' => $specialtyId,
        ]);
    }

    #[Route('/medecins/{id}', name: 'app_doctor_show', requirements: ['id' => '\d+'])]
    public function show(Doctor $doctor): Response
    {
        return $this->render('doctor/show.html.twig', [
            'doctor' => $doctor,
        ]);
    }

    #[Route('/specialites', name: 'app_specialties')]
    public function specialties(SpecialtyRepository $specialtyRepository): Response
    {
        return $this->render('doctor/specialties.html.twig', [
            'specialties' => $specialtyRepository->findBy([], ['name' => 'ASC']),
        ]);
    }
}