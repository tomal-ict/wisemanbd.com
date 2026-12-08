import React, { useEffect } from 'react';
import { BrowserRouter, Route, Routes, useLocation } from 'react-router-dom';
import { StoreProvider } from './context/StoreContext';
import { getBasePath } from './lib/secureApi';
import Layout from './components/Layout';
import HomePage from './pages/HomePage';
import ProductDetailPage from './pages/ProductDetailPage';
import CatalogPage from './pages/CatalogPage';
import AllCategoriesPage from './pages/AllCategoriesPage';
import AllBrandsPage from './pages/AllBrandsPage';
import FlashDealsPage from './pages/FlashDealsPage';
import CouponsPage from './pages/CouponsPage';
import CartPage from './pages/CartPage';
import OrderConfirmedPage from './pages/OrderConfirmedPage';
import TrackOrderPage from './pages/TrackOrderPage';
import LandingPage from './pages/LandingPage';
import AuthPage from './pages/AuthPage';
import CustomerAccountPage from './pages/CustomerAccountPage';
import { BlogDetailPage, BlogListPage, CmsPage } from './pages/BlogAndCmsPages';

function ScrollToTop() {
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo(0, 0);
  }, [pathname]);
  return null;
}

function StoreRoutes() {
  const { pathname } = useLocation();
  const isLanding = pathname.startsWith('/landing/');

  return (
    <Layout hideChrome={isLanding}>
      <ScrollToTop />
      <Routes>
        <Route path="/" element={<HomePage />} />
        <Route path="/product/:slug" element={<ProductDetailPage />} />
        <Route path="/search" element={<CatalogPage />} />
        <Route path="/category/:slug" element={<CatalogPage />} />
        <Route path="/brand/:slug" element={<CatalogPage />} />
        <Route path="/categories" element={<AllCategoriesPage />} />
        <Route path="/brands" element={<AllBrandsPage />} />
        <Route path="/flash-deals" element={<FlashDealsPage />} />
        <Route path="/flash-deal/:slug" element={<FlashDealsPage />} />
        <Route path="/coupons" element={<CouponsPage />} />
        <Route path="/cart" element={<CartPage />} />
        <Route path="/order-confirmed" element={<OrderConfirmedPage />} />
        <Route path="/track-your-order" element={<TrackOrderPage />} />
        <Route path="/landing/:id" element={<LandingPage />} />
        <Route path="/login" element={<AuthPage mode="login" />} />
        <Route path="/users/login" element={<AuthPage mode="login" />} />
        <Route path="/register" element={<AuthPage mode="register" />} />
        <Route path="/users/registration" element={<AuthPage mode="register" />} />
        <Route path="/dashboard" element={<CustomerAccountPage defaultTab="orders" />} />
        <Route path="/purchase_history" element={<CustomerAccountPage defaultTab="orders" />} />
        <Route path="/wishlists" element={<CustomerAccountPage defaultTab="wishlist" />} />
        <Route path="/profile" element={<CustomerAccountPage defaultTab="profile" />} />
        <Route path="/blog" element={<BlogListPage />} />
        <Route path="/blog/:slug" element={<BlogDetailPage />} />
        <Route path="/:slug" element={<CmsPage />} />
      </Routes>
    </Layout>
  );
}

export default function App() {
  const base = getBasePath() || '/';
  return (
    <StoreProvider>
      <BrowserRouter basename={base}>
        <StoreRoutes />
      </BrowserRouter>
    </StoreProvider>
  );
}
