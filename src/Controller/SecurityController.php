<?php
namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class SecurityController extends AbstractController
{
    #[Route('/signup', name: 'app_signup', methods: ['GET', 'POST'])]
    public function signup(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        
        if ($request->isMethod('POST')) {
            $data = json_decode($request->getContent(), true);
            $form->submit($data);
            
            if ($form->isValid()) {
                $user->setPassword($hasher->hashPassword($user, $user->getPassword()));
                $em->persist($user);
                $em->flush();
                return new JsonResponse(['status' => 'success', 'message' => 'Account created successfully!']);
            }
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid data.']);
        }
        
        return $this->render('security/signup.html.twig');
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        if ($request->isMethod('POST')) {
            $data = json_decode($request->getContent(), true);
            $user = $em->getRepository(User::class)->findOneBy(['email' => $data['email'] ?? '']);
            
            if ($user && $hasher->isPasswordValid($user, $data['password'] ?? '')) {
                $request->getSession()->set('user_id', $user->getId());
                return new JsonResponse([
                    'status' => 'success',
                    'username' => $user->getUsername(),
                    'redirect' => $user->getRole() === 'admin' ? '/admin' : '/home'
                ]);
            }
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid credentials.']);
        }
        
        return $this->render('security/login.html.twig');
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(Request $request): Response
    {
        $request->getSession()->clear();
        return $this->redirectToRoute('app_login');
    }
}
?>
